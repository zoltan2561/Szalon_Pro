<?php

namespace App\Console\Commands;

use App\Models\Salon;
use App\Models\Tenant;
use App\Services\SalonInstaller;
use App\Services\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class InstallDemoTenants extends Command
{
    protected $signature = 'salon:install-demo-tenants';

    protected $description = 'A barber és körmös bemutató létrehozása a közös alkalmazásban';

    public function handle(TenantContext $context, SalonInstaller $installer): int
    {
        foreach (['barber', 'nails'] as $style) {
            DB::transaction(function () use ($style, $context, $installer): void {
                $domain = $style.'.'.config('tenancy.base_domain');
                $tenant = Tenant::where('slug', $style)->orWhere('domain', $domain)->lockForUpdate()->first();
                if ($tenant) {
                    if ($tenant->slug !== $style || $tenant->domain !== $domain || ! $context->run($tenant, fn (): bool => Salon::where('demo', true)->where('theme', $style)->exists())) {
                        throw new RuntimeException('A demó neve vagy webcíme már használatban van: '.$domain);
                    }

                    return;
                }
                $tenant = Tenant::create(['name' => __('showroom.'.$style.'_name', [], 'hu'), 'slug' => $style, 'domain' => $domain, 'status' => 'active']);
                $context->run($tenant, function () use ($style, $installer): void {
                    $installer->install($style.'@example.invalid', Str::random(64), $style, false);
                    if ($this->call('salon:demo-user') !== self::SUCCESS || $this->call('salon:demo-data') !== self::SUCCESS) {
                        throw new RuntimeException('A bemutató előkészítése sikertelen.');
                    }
                });
            });
        }

        return self::SUCCESS;
    }
}
