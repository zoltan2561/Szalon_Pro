<?php

namespace App\Services;

use App\Models\Salon;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Support\Str;

class SalonSetup
{
    public const Steps = ['business', 'hours', 'services', 'staff', 'brand', 'policy'];

    /** @return array<string, string> */
    public function steps(Salon $salon): array
    {
        $contact = collect([$salon->address, $salon->email, $salon->phone])->filter()->count();

        return [
            'business' => $contact === 3 && filled($salon->name) && ! app(SmsGateway::class)->isPlaceholderNumber($salon->phone) ? 'done' : ($contact ? 'partial' : 'empty'),
            'hours' => collect($salon->opening_hours)->filter()->isNotEmpty() ? 'done' : 'empty',
            'services' => Service::where('active', true)->exists() ? 'done' : 'empty',
            'staff' => app(Availability::class)->ready(requireEveryService: true) ? 'done' : (Staff::where('active', true)->exists() ? 'partial' : 'empty'),
            'brand' => $salon->logo || $salon->hero_image || $salon->branding_reviewed_at ? 'done' : 'empty',
            'policy' => $this->usablePrivacy($salon->privacy) && filled($salon->terms) ? 'done' : ($salon->terms || $salon->privacy ? 'partial' : 'empty'),
        ];
    }

    /** @param array<string, string> $steps */
    public function ready(array $steps): bool
    {
        unset($steps['brand']);

        return count(array_filter($steps, fn (string $state): bool => $state !== 'done')) === 0;
    }

    public function applyTemplate(Salon $salon, string $theme): void
    {
        if (! Service::where('active', true)->exists()) {
            foreach ($this->template($theme, $salon->currency) as $index => $row) {
                Service::create($row + ['category' => __('launch.'.$theme), 'sort_order' => $index + 1]);
            }
        }
    }

    public function usablePrivacy(?string $privacy): bool
    {
        return filled($privacy) && ! Str::contains(Str::lower(Str::ascii($privacy)), ['bemutato tajekoztato', 'eles hasznalatra nem alkalmas']);
    }

    public function needsDetailedHours(Salon $salon): bool
    {
        $openDays = collect($salon->opening_hours)->filter();

        return $openDays->contains(fn (array $ranges): bool => count($ranges) !== 1 || $ranges !== $openDays->first());
    }

    /** @return list<array{name: string, duration_minutes: int, price: int}> */
    public function template(string $theme, string $currency): array
    {
        $minutes = match ($theme) {
            'barber' => [30, 45, 20, 60],
            'nails' => [45, 60, 90, 60],
            default => [45, 30, 90, 45],
        };
        $prices = match ($currency) {
            'EUR' => [25, 20, 40, 30],
            'UAH' => [700, 550, 1100, 850],
            default => [8500, 6500, 14000, 9500],
        };
        $rows = [];
        foreach (explode('|', __('launch.list_'.$theme)) as $index => $name) {
            $rows[] = ['name' => $name, 'duration_minutes' => $minutes[$index], 'price' => $prices[$index]];
        }

        return $rows;
    }
}
