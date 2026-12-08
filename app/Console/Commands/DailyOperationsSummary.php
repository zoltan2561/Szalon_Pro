<?php

namespace App\Console\Commands;

use App\Services\OperationsAlerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class DailyOperationsSummary extends Command
{
    protected $signature = 'salon:operations-summary';

    protected $description = 'Napi üzemeltetési összefoglaló';

    public function handle(OperationsAlerts $alerts): int
    {
        if (! config('salon.alert_email') || ! config('salon.alert_summary')) {
            return self::SUCCESS;
        }
        $files = glob(config('salon.backup_directory').'/*.backup') ?: [];
        $latest = 0;
        foreach ($files as $file) {
            if (! is_link($file) && is_file($file) && preg_match('/^\d{8}-\d{6}-[a-f0-9]{8}\.backup$/D', basename($file))) {
                $latest = max($latest, filemtime($file));
            }
        }
        $age = $latest ? (now()->timestamp - $latest) / 3600 : null;
        try {
            $healthy = Artisan::call('salon:doctor') === 0;
            $failed = DB::table('failed_jobs')->count();
        } catch (\Throwable) {
            $healthy = false;
            $failed = __('operations.unknown');
        }
        $alerts->send(__('operations.summary'), __('operations.metrics', ['doctor' => __('operations.'.($healthy ? 'ok' : 'warning')), 'failed' => $failed, 'age' => $age === null ? __('operations.unknown') : round($age, 1)]).($age === null || $age > 36 ? "\n".__('operations.stale') : ''));

        return self::SUCCESS;
    }
}
