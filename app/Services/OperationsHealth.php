<?php

namespace App\Services;

use App\Console\Commands\BackupSalon;
use App\Models\Salon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class OperationsHealth
{
    /** @return list<string> */
    public function pendingMigrations(): array
    {
        $migrator = app('migrator');
        $files = array_keys($migrator->getMigrationFiles(database_path('migrations')));

        return $migrator->repositoryExists() ? array_values(array_diff($files, $migrator->getRepository()->getRan())) : $files;
    }

    public function schemaReady(): bool
    {
        try {
            if ($this->pendingMigrations() !== []) {
                return false;
            }
            foreach (BackupSalon::TABLES as $table) {
                if (! Schema::hasTable($table)) {
                    return false;
                }
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function heartbeatKey(string $channel): string
    {
        return 'salon:heartbeat:'.hash('sha256', (string) config('database.connections.'.config('database.default').'.database')).':tenant:'.app(TenantContext::class)->id().':'.$channel;
    }

    public function recordRun(string $channel): void
    {
        Cache::forever($this->heartbeatKey($channel), now()->toIso8601String());
    }

    public function lastRun(string $channel): ?CarbonImmutable
    {
        $value = Cache::get($this->heartbeatKey($channel));

        return is_string($value) ? CarbonImmutable::parse($value) : null;
    }

    public function recordPasswordResetFailure(): void
    {
        Cache::put($this->heartbeatKey('password_reset_failure'), now()->toIso8601String(), now()->addHour());
    }

    /** @return array{email: int, sms: int} */
    public function dueCounts(): array
    {
        $counts = [];
        foreach (['email' => 'outbox_messages', 'sms' => 'sms_outbox_messages'] as $channel => $table) {
            $counts[$channel] = Schema::hasTable($table) ? DB::table($table)->where('tenant_id', app(TenantContext::class)->id())->whereIn('status', ['pending', 'retry', 'failed', 'uncertain'])->where('scheduled_at', '<=', now())->count() : 0;
        }

        return $counts;
    }

    /** @return array<string, string> */
    public function warnings(): array
    {
        $warnings = [];
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() !== ':memory:' && strtolower($connection->selectOne('PRAGMA journal_mode')->journal_mode) !== 'wal') {
            $warnings['sqlite_wal'] = __('admin_messages.the_sqlite_database_is_not_using_wal_mode');
        }
        $smsEnabled = Schema::hasTable('salons') && (Salon::query()->first()?->featureEnabled('sms') ?? false);
        if (Schema::hasTable('fiscal_documents')) {
            $billingIssues = DB::table('fiscal_documents')->where('tenant_id', app(TenantContext::class)->id())->where(function ($query): void {
                $query->whereIn('status', ['failed', 'uncertain', 'pending'])->orWhere(fn ($stale) => $stale->where('status', 'sending')->where('last_attempt_at', '<', now()->subMinutes(5)));
            })->count();
            if ($billingIssues) {
                $warnings['billing_documents'] = __('admin_messages.document_requests_awaiting_reconciliation_or_correction_count', ['count' => $billingIssues]);
            }
        }
        if (! $this->schemaReady()) {
            $warnings['schema'] = __('admin_messages.a_database_update_is_required_contact_your_system');
        }
        $queueConnection = DB::connection(config('queue.connections.database.connection'));
        $queueTable = config('queue.connections.database.table', 'jobs');
        if ($queueConnection->getSchemaBuilder()->hasTable($queueTable)) {
            $tenantId = app(TenantContext::class)->id();
            $stalePasswordRequests = $queueConnection->table($queueTable)->where('queue', 'password-resets')->where(function ($query) use ($tenantId): void {
                $query->where('payload->tenant_id', $tenantId);
                if ($tenantId === 1) {
                    $query->orWhereNull('payload->tenant_id');
                }
            })->where('created_at', '<', now()->subMinutes(5)->timestamp)->where('available_at', '<=', now()->timestamp)->count();
            if ($stalePasswordRequests > 0) {
                $warnings['password_reset_queue'] = __('admin_messages.password_reset_requests_waiting_longer_than_five_minutes', ['count' => $stalePasswordRequests]);
            }
        }
        $lastPasswordResetFailure = $this->lastRun('password_reset_failure');
        if ($lastPasswordResetFailure && $lastPasswordResetFailure->gte(now()->subHour())) {
            $warnings['password_reset_delivery'] = __('admin_messages.a_password_reset_email_failed_to_send_in');
        }
        if (app()->environment('production') && config('app.debug')) {
            $warnings['debug'] = __('admin_messages.debug_mode_is_enabled_in_the_production_environment');
        }
        foreach (['email' => 'E-mail', 'sms' => 'SMS'] as $channel => $label) {
            if ($channel === 'sms' && ! $smsEnabled) {
                continue;
            }
            $lastRun = $this->lastRun($channel);
            if (! $lastRun || $lastRun->lt(now()->subMinutes(5))) {
                $warnings['heartbeat_'.$channel] = __('admin_messages.channel_the_scheduled_task_has_not_reported_a', ['channel' => $label]);
            }
        }
        foreach ($this->dueCounts() as $channel => $count) {
            if ($count > 0) {
                $warnings['due_'.$channel] = ($channel === 'sms' ? 'SMS' : 'E-mail').': '.__('admin_messages.due_notifications_awaiting_processing_or_review_count', ['count' => $count]);
            }
        }
        if (! $this->mailReady()) {
            $warnings['mail'] = __('admin_messages.outgoing_email_is_not_configured_a_local_email');
            $warnings['password_reset'] = __('admin_messages.online_password_resets_cannot_reach_users_until_outgoing');
        }
        if ($smsEnabled && ! app(SmsGateway::class)->configured()) {
            $warnings['sms'] = __('admin_messages.the_sms_module_is_on_but_the_provider');
        }
        if (Schema::hasColumn('salons', 'billing_agent_key') && Salon::current()->featureEnabled('billing') && ! app(BillingService::class)->configured()) {
            $warnings['billing_configuration'] = __('admin_messages.document_issuance_is_not_yet_configured_or_enabled');
        }

        return $warnings;
    }

    public function mailReady(): bool
    {
        $transport = config('mail.mailers.'.config('mail.default').'.transport');
        $configured = match ($transport) {
            'smtp' => filled(config('mail.mailers.smtp.host')) && ! in_array(config('mail.mailers.smtp.host'), ['127.0.0.1', 'localhost']),
            'sendmail' => filled(config('mail.mailers.sendmail.path')),
            'postmark' => filled(config('services.postmark.key')),
            'resend' => filled(config('services.resend.key')),
            'ses', 'ses-v2' => filled(config('services.ses.key')) && filled(config('services.ses.secret')),
            default => false,
        };

        return $configured && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false;
    }
}
