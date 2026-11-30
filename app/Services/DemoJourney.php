<?php

namespace App\Services;

use App\Models\Salon;

class DemoJourney
{
    public const ProductUrl = 'https://szoftlab.hu/termekek/szalonpro';

    public function contact(string $placement, string $type = 'order'): string
    {
        $source = request()->getHost();
        if (! in_array($source, ['szalon.pro', 'barber.szalon.pro', 'nails.szalon.pro'], true)) {
            $source = ['salon' => 'szalon.pro', 'barber' => 'barber.szalon.pro', 'nails' => 'nails.szalon.pro'][Salon::current()->theme] ?? 'szalon.pro';
        }

        return 'https://szoftlab.hu/kapcsolat?'.http_build_query([
            'tipus' => $type === 'question' ? 'question' : 'order', 'termek' => 'szalonpro', 'csomag' => 'monthly',
            'utm_source' => $source, 'utm_medium' => 'demo', 'utm_campaign' => $placement,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array<string, string> */
    public function faq(): array
    {
        return array_column(__('demo_faq'), 'answer', 'question');
    }

    public function indexable(): bool
    {
        return Salon::current()->demo && config('salon.demo_hub')
            && Salon::current()->theme === 'salon'
            && request()->getHost() === 'szalon.pro' && request()->routeIs('home') && ! request()->query();
    }
}
