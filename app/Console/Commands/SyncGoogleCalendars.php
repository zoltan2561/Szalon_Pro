<?php

namespace App\Console\Commands;

use App\Models\GoogleCalendarConnection;
use App\Services\GoogleCalendarSync;
use App\Services\TenantContext;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('salon:google-sync')]
#[Description('Kapcsolt Google-naptárak foglalásainak és külső foglaltságának frissítése')]
class SyncGoogleCalendars extends Command
{
    public function handle(GoogleCalendarSync $sync, TenantContext $tenants): int
    {
        $failures = 0;
        $connections = 0;
        $skipped = 0;
        $tenantFailures = $tenants->eachSafely('salon:google-sync', function () use ($sync, &$failures, &$connections, &$skipped): void {
            foreach (GoogleCalendarConnection::query()->lazyById() as $connection) {
                try {
                    if (! $sync->sync($connection, scheduled: true)) {
                        $skipped++;

                        continue;
                    }
                    $connections++;
                } catch (Throwable $exception) {
                    $failures++;
                    $code = GoogleCalendarSync::failureCode($exception);
                    Log::warning('Google Calendar sync failed.', [
                        'operation' => 'salon:google-sync',
                        'tenant_id' => $connection->tenant_id,
                        'connection_id' => $connection->id,
                        'exception_class' => $exception::class,
                        'message' => $code,
                        'source' => basename($exception->getFile()).':'.$exception->getLine(),
                        'next_retry_at' => $connection->next_retry_at?->toIso8601String(),
                    ]);
                    $this->error("Google Naptár #{$connection->id}: {$code}.");
                }
            }
        });

        $failures += $tenantFailures;
        $this->info("Google Naptár: {$connections} frissítve, {$skipped} kihagyva, {$failures} hiba.");

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
