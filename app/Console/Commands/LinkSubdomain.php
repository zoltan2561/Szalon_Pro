<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\SubdomainLinker;
use Illuminate\Console\Command;
use RuntimeException;

class LinkSubdomain extends Command
{
    protected $signature = 'salon:link-subdomain {slug} {--dry-run}';

    protected $description = 'Ellenőrzött helykitöltő mentése és aldomain bekötése a közös alkalmazásba';

    public function handle(SubdomainLinker $linker): int
    {
        $tenant = Tenant::where('slug', $this->argument('slug'))->first();
        if (! $tenant) {
            $this->error('Ismeretlen szalon.');

            return self::FAILURE;
        }
        try {
            $this->info($linker->link($tenant, $this->option('dry-run')));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
