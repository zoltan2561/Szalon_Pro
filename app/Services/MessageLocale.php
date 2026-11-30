<?php

namespace App\Services;

use App\Models\Salon;
use Carbon\CarbonInterface;

class MessageLocale
{
    public static function stored(?string $locale): string
    {
        return in_array($locale, Salon::SupportedLocales, true) ? $locale : 'hu';
    }

    public static function date(CarbonInterface $date, Salon $salon, bool $withTime = true): string
    {
        $pattern = match (app()->getLocale()) {
            'en' => 'D MMM YYYY',
            'uk' => 'D MMMM YYYY',
            default => 'YYYY. MM. DD.',
        };

        return $date->copy()->timezone($salon->timezone)->locale(app()->getLocale())->isoFormat($pattern.($withTime ? ' HH:mm' : ''));
    }

    public static function zone(Salon $salon): string
    {
        return $salon->timezone === 'Europe/Budapest' ? __('notifications.time_budapest') : $salon->timezone;
    }

    public static function link(string $route, string $token): string
    {
        return route($route, ['token' => $token] + self::query(app()->getLocale()));
    }

    /** @return array{lang?: string} */
    public static function query(string $locale): array
    {
        return $locale === 'hu' ? [] : ['lang' => $locale];
    }
}
