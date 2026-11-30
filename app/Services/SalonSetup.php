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
            ['label' => 'Szolgáltatások és árak', 'url' => route('admin.services'), 'complete' => Service::where('active', true)->exists()],
            ['label' => 'Cím és elérhetőség', 'url' => route('admin.settings').'#settings-business', 'complete' => filled($salon->address) && filled($salon->email) && filled($salon->phone)],
            ['label' => 'Nyitvatartás', 'url' => route('admin.settings').'#settings-hours', 'complete' => collect($salon->opening_hours ?? [])->contains(fn (array $ranges): bool => $ranges !== [])],
            ['label' => 'Munkatársak és munkarend', 'url' => route('admin.staff'), 'complete' => Staff::where('active', true)->get()->contains(fn (Staff $staff): bool => collect($staff->weekly_hours ?? [])->contains(fn (array $ranges): bool => $ranges !== []))],
            ['label' => 'Foglalási és adatkezelési feltételek', 'url' => route('admin.settings').'#settings-booking', 'complete' => filled($salon->terms) && filled($salon->privacy)],
            ['label' => 'Online foglalás közzététele', 'url' => route('admin.settings').'#settings-publish', 'complete' => $salon->published && app(Availability::class)->ready()],
        ];
    }
}
