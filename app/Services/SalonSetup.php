<?php

namespace App\Services;

use App\Models\Salon;
use App\Models\Service;
use App\Models\Staff;

class SalonSetup
{
    /** @return list<array{label: string, url: string, complete: bool}> */
    public function steps(Salon $salon): array
    {
        return [
            ['label' => __('admin_messages.services_and_prices'), 'url' => route('admin.services'), 'complete' => Service::where('active', true)->exists()],
            ['label' => __('admin_messages.address_and_contact_details'), 'url' => route('admin.settings').'#settings-business', 'complete' => filled($salon->address) && filled($salon->email) && filled($salon->phone)],
            ['label' => __('admin_messages.opening_hours'), 'url' => route('admin.settings').'#settings-hours', 'complete' => collect($salon->opening_hours ?? [])->contains(fn (array $ranges): bool => $ranges !== [])],
            ['label' => __('admin_messages.staff_and_working_hours'), 'url' => route('admin.staff'), 'complete' => Staff::where('active', true)->get()->contains(fn (Staff $staff): bool => collect($staff->weekly_hours ?? [])->contains(fn (array $ranges): bool => $ranges !== []))],
            ['label' => __('admin_messages.booking_terms_and_privacy_notice'), 'url' => route('admin.settings').'#settings-booking', 'complete' => filled($salon->terms) && filled($salon->privacy)],
            ['label' => __('admin_messages.publish_online_booking'), 'url' => route('admin.settings').'#settings-publish', 'complete' => $salon->published && app(Availability::class)->ready()],
        ];
    }
}
