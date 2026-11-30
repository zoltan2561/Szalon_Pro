<?php

namespace App\Console\Commands;

use App\Models\Salon;
use App\Models\Tenant;
use App\Services\SalonRegionalSettings;
use App\Services\TenantContext;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('salon:configure {slug} {--locales=} {--default-locale=} {--currency=} {--dry-run} {--confirm-currency : Meglévő összegek változatlan számértékkel az új pénznemben}')]
#[Description('Egy szalon nyelveinek és pénznemének beállítása')]
class ConfigureSalon extends Command
{
    public function handle(TenantContext $context, SalonRegionalSettings $regional): int
    {
        $tenant = Tenant::where('slug', $this->argument('slug'))->first();
        if (! $tenant) {
            $this->error('Ismeretlen szalon.');

            return self::FAILURE;
        }
        $locales = $this->option('locales');
        $input = array_filter([
            'enabled_locales' => is_string($locales) ? array_map('trim', explode(',', $locales)) : null,
            'default_locale' => $this->option('default-locale'),
            'currency' => $this->option('currency'),
        ], fn ($value): bool => $value !== null);
        if ($this->option('dry-run')) {
            $before = $context->run($tenant, fn (): array => $regional->current(Salon::current()));
            $this->line('Jelenleg · '.implode(', ', $before['enabled_locales']).' · '.$before['default_locale'].' · '.$before['currency']);
        }
        try {
            $result = $context->run($tenant, fn (): array => $regional->update($input, 'cli', null, $this->option('confirm-currency'), $this->option('dry-run')));
        } catch (ValidationException $error) {
            foreach ($error->validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }
        $this->info(($this->option('dry-run') ? 'Próba · ' : '').$tenant->domain.' · '.implode(', ', $result['enabled_locales']).' · '.$result['default_locale'].' · '.$result['currency']);

        return self::SUCCESS;
    }
}
