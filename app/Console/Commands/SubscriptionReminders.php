<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TrialExpiryReminder;
use App\Services\TenantSubscription;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class SubscriptionReminders extends Command
{
    protected $signature = 'salon:subscription-reminders';

    protected $description = 'Emlékeztetők a próbaidő végéről a főadminnak';

    public function handle(): int
    {
        if (! config('salon.trial_reminders')) {
            return self::SUCCESS;
        }
        $admins = User::withoutGlobalScopes()->where('tenant_id', 1)->where('is_super_admin', true)->where('is_demo_viewer', false)->get();
        if ($admins->isEmpty()) {
            return self::SUCCESS;
        }
        $today = CarbonImmutable::today('Europe/Budapest');
        $dates = array_map(fn (int $days): string => $today->addDays($days)->toDateString(), [0, 1, 3]);
        Tenant::whereKeyNot(1)->where('subscription_status', 'trial')->whereIn('trial_ends_on', $dates)->eachById(function (Tenant $tenant) use ($admins): void {
            DB::transaction(function () use ($tenant, $admins): void {
                $locked = Tenant::lockForUpdate()->find($tenant->id);
                $days = $locked ? TenantSubscription::days($locked) : null;
                if (! in_array($days, [0, 1, 3], true)) {
                    return;
                }
                $key = $locked->trial_ends_on.'-'.$days;
                if ($locked->trial_reminder_key === $key) {
                    return;
                }
                Notification::send($admins, new TrialExpiryReminder($locked->name, $days, $locked->id));
                $locked->update(['trial_reminder_key' => $key]);
            });
        });

        return self::SUCCESS;
    }
}
