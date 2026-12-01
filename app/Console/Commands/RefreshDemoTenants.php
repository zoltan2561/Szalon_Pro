<?php

namespace App\Console\Commands;

use App\Models\Salon;
use App\Services\TenantContext;
use Illuminate\Console\Command;
use RuntimeException;

class RefreshDemoTenants extends Command
{
    protected $signature = 'salon:refresh-demos {--repair-showroom}';

    protected $description = 'Az aktív bemutatók mintafoglalásainak frissítése';

    public function handle(TenantContext $context): int
    {
        $failures = $context->eachSafely($this->getName(), function (): void {
            if (Salon::where('demo', true)->where('published', true)->exists()
                && $this->call('salon:demo-data', ['--refresh' => true, '--repair-showroom' => $this->option('repair-showroom')]) !== self::SUCCESS) {
                throw new RuntimeException('A demó mintanaptárának frissítése sikertelen.');
            }
        });

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
