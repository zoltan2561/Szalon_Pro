<?php

use App\Services\AutomaticBookingCompletion;
use App\Services\NotificationSender;
use App\Services\OperationsHealth;
use App\Services\TenantContext;
use App\Services\WaitlistOffers;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('salon:notify', function (NotificationSender $sender, OperationsHealth $health, TenantContext $tenants): int {
    $failures = $tenants->eachSafely('salon:notify', function () use ($sender, $health): void {
        try {
            $this->info($sender->sendDue().' értesítés feldolgozva. Hibás küldési próbálkozás: '.$sender->failedCount().'.');
        } finally {
            $health->recordRun('email');
        }
    });

    return $failures ? Command::FAILURE : Command::SUCCESS;
})->purpose('Esedékes tartós értesítési sor feldolgozása');
Schedule::command('salon:refresh-demos')->dailyAt('03:45')->withoutOverlapping();
Schedule::command('salon:notify')->everyMinute()->withoutOverlapping();
Artisan::command('salon:complete-expired', function (AutomaticBookingCompletion $completion, TenantContext $tenants): int {
    $failures = $tenants->eachSafely('salon:complete-expired', function () use ($completion): void {
        $this->info($completion->completeDue().' foglalás automatikusan lezárva.');
    });

    return $failures ? Command::FAILURE : Command::SUCCESS;
})->purpose('Egy órája lejárt, visszaigazolt foglalások automatikus lezárása');
Schedule::command('salon:complete-expired')->everyMinute()->withoutOverlapping();
Artisan::command('salon:waitlist-offers', function (WaitlistOffers $offers, TenantContext $tenants): int {
    $failures = $tenants->eachSafely('salon:waitlist-offers', function () use ($offers): void {
        $prepared = $offers->prepare();
        $sent = $offers->sendDue();
        $this->info($prepared.' új ajánlat készült, '.$sent.' értesítés küldése elindult.');
    });

    return $failures ? Command::FAILURE : Command::SUCCESS;
})->purpose('Hozzájárult várólistás vendégek szabadhely-ajánlatainak kezelése');
Schedule::command('salon:waitlist-offers')->everyMinute()->withoutOverlapping();
Schedule::command('queue:work database --queue=password-resets --stop-when-empty --max-time=50 --tries=1')->everyMinute()->withoutOverlapping();
Schedule::command('salon:subscription-reminders')->dailyAt('08:00')->timezone('Europe/Budapest')->withoutOverlapping()->when(fn (): bool => (bool) config('salon.trial_reminders'));
if (config('salon.trial_requests') || config('salon.trial_reminders')) {
    Schedule::command('queue:work database --queue=trial-notifications --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
}
Schedule::command('salon:sms-notify')->everyMinute()->withoutOverlapping();
Schedule::command('salon:google-sync')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('salon:operations-summary')->dailyAt('07:00')->timezone('Europe/Budapest')->when(fn (): bool => (bool) config('salon.alert_summary') && filled(config('salon.alert_email')));
Schedule::command('salon:backup')->dailyAt('02:15')->withoutOverlapping();
Schedule::command('salon:prune-backups --days=30')->weeklyOn(7, '03:15')->timezone('UTC')->withoutOverlapping();
