<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\FiscalDocument;
use App\Models\GiftVoucher;
use App\Models\Salon;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalonRegionalSettings
{
    public function hasAmounts(): bool
    {
        return Service::where('price', '>', 0)->exists()
            || Booking::where(fn ($query) => $query->where('price', '>', 0)->orWhere('actual_amount', '>', 0))->exists()
            || GiftVoucher::where('initial_amount', '>', 0)->exists();
    }

    /** @return array{enabled_locales: list<string>, default_locale: string, currency: string} */
    public function current(Salon $salon): array
    {
        return ['enabled_locales' => $salon->languages(), 'default_locale' => $salon->default_locale, 'currency' => $salon->currency];
    }

    /**
     * @param  array{enabled_locales?: mixed, default_locale?: mixed, currency?: mixed}  $input
     * @return array{enabled_locales: list<string>, default_locale: string, currency: string}
     */
    public function update(array $input, string $source, ?int $actorId, bool $confirmCurrency = false, bool $dryRun = false): array
    {
        return DB::transaction(function () use ($input, $source, $actorId, $confirmCurrency, $dryRun): array {
            $salon = Salon::query()->lockForUpdate()->firstOrFail();
            $before = $this->current($salon);
            $settings = Validator::make($input + $before, [
                'enabled_locales' => ['required', 'array', 'list', 'min:1', 'max:3'],
                'enabled_locales.*' => ['required', 'string', 'distinct', Rule::in(Salon::SupportedLocales)],
                'default_locale' => ['required', 'string', Rule::in(Salon::SupportedLocales)],
                'currency' => ['required', 'string', Rule::in(Money::Currencies)],
            ], [
                'enabled_locales.*' => __('regional.invalid_locales'),
                'enabled_locales.*.*' => __('regional.invalid_locales'),
                'default_locale.*' => __('regional.invalid_default'),
                'currency.*' => __('regional.invalid_currency'),
            ])->validate();
            if (! in_array($settings['default_locale'], $settings['enabled_locales'], true)) {
                throw ValidationException::withMessages(['default_locale' => __('regional.invalid_default')]);
            }
            $settings['enabled_locales'] = array_values(array_intersect(Salon::SupportedLocales, $settings['enabled_locales']));
            if ($before == $settings || $dryRun) {
                return $settings;
            }
            if ($settings['currency'] !== $before['currency']) {
                if (! $confirmCurrency && $this->hasAmounts()) {
                    throw ValidationException::withMessages(['confirm_currency' => __('regional.confirmation')]);
                }
                if (FiscalDocument::whereIn('status', ['sending', 'uncertain'])->exists()) {
                    throw ValidationException::withMessages(['currency' => __('regional.pending_invoice')]);
                }
            }
            $salon->update($settings);
            DB::table('salon_regional_changes')->insert([
                'tenant_id' => $salon->tenant_id,
                'actor_id' => $actorId,
                'source' => $source,
                'previous_settings' => json_encode($before, JSON_THROW_ON_ERROR),
                'new_settings' => json_encode($settings, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $settings;
        }, 5);
    }
}
