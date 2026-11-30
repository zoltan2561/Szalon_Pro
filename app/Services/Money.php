<?php

namespace App\Services;

use App\Models\Salon;

class Money
{
    public const Currencies = ['HUF', 'EUR', 'UAH'];

    public static function symbol(?Salon $salon = null): string
    {
        return match (($salon ?? Salon::current())->currency) {
            'EUR' => '€',
            'UAH' => '₴',
            default => 'Ft',
        };
    }

    public static function format(int $amount, ?Salon $salon = null, ?string $locale = null): string
    {
        $symbol = self::symbol($salon);
        $locale ??= app()->getLocale();
        $number = number_format($amount, 0, '.', $locale === 'en' ? ',' : ' ');

        return $locale === 'en' && $symbol !== 'Ft' ? $symbol.$number : $number.' '.$symbol;
    }

    public static function price(int $amount, ?string $kind = null, ?Salon $salon = null, bool $free = true): string
    {
        if ($free && $amount === 0) {
            return __('regional.free');
        }
        $amountText = self::format($amount, $salon);

        return match ($kind) {
            'from' => __('regional.from', ['price' => $amountText]),
            'indicative' => __('regional.indicative', ['price' => $amountText]),
            default => $amountText,
        };
    }
}
