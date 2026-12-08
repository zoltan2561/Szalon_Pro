<?php

namespace App\Services;

use App\Models\Salon;
use App\Models\Service;
use App\Models\Tenant;

class TenantLaunchChecklist
{
    /** @return array<string,array{title:string,ready:bool,detail:string}> */
    public function steps(Tenant $tenant): array
    {
        return app(TenantContext::class)->run($tenant, function () use ($tenant): array {
            $salon = Salon::query()->first();
            $linked = app(SubdomainLinker::class)->isLinked($tenant);
            $reachable = $tenant->reachability_status === 'ready';
            $invited = filled($tenant->invite_accepted_at) || filled($tenant->invite_sent_at);
            $service = Service::where('active', true)->exists();
            $hours = collect($salon?->opening_hours)->filter()->isNotEmpty();
            $published = $salon?->published && ($salon->demo || app(Availability::class)->ready()) && $tenant->status === 'active';

            return [
                'domain' => ['title' => 'Aldomain bekötése', 'ready' => $linked, 'detail' => $linked ? 'Az aldomain a közös alkalmazásra mutat.' : 'A hPanelben hozd létre az aldomaint, ellenőrizd a DNS-rekordját, majd a helykitöltő ellenőrzése után kösd be a közös public_html mappába.'],
                'https' => ['title' => 'HTTPS és alkalmazás', 'ready' => $reachable, 'detail' => TenantReachability::label($tenant->reachability_status).'. '.($reachable ? 'Utolsó ellenőrzés: '.$tenant->reachability_checked_at : 'Az aldomain létrehozása után aktiváld az SSL-t a hPanelben, majd válaszd az Elérhetőség ellenőrzése műveletet. '.TenantReachability::guidance($tenant->reachability_status ?? 'unknown'))],
                'invitation' => ['title' => 'Tulajdonosi meghívó', 'ready' => $invited, 'detail' => OwnerInvitations::label($tenant).'. '.($tenant->invite_accepted_at ? 'A tulajdonos már beléphet.' : ($invited ? 'Várd meg a tulajdonos visszajelzését. Lejárt link esetén küldj új meghívót.' : 'Sikeres HTTPS-ellenőrzés után ellenőrizd a címzettet, majd küldd el a meghívót.'))],
                'services' => ['title' => 'Szolgáltatások', 'ready' => $service, 'detail' => $service ? 'Van foglalhatóként beállított szolgáltatás.' : (Service::exists() ? 'Aktiválj egy szolgáltatást a szalon adminfelületén.' : 'Alkalmazd a szakági sablont, majd egyeztesd az árakat és az időtartamokat.')],
                'hours' => ['title' => 'Nyitvatartás', 'ready' => $hours, 'detail' => $hours ? 'A szalon megadott nyitvatartási időt.' : 'A szalon adminfelületén állíts be legalább egy nyitvatartási napot és idősávot.'],
                'publication' => ['title' => 'Publikálás', 'ready' => $published, 'detail' => $published ? 'A vendégek számára elérhető a nyitóoldal.' : ($tenant->status !== 'active' ? 'A példány fel van függesztve. Ellenőrizd az állapotát.' : 'Hamarosan nyitunk. Ellenőrizd a szolgáltatásokhoz rendelt munkatársakat és az időbeosztást, majd publikáld az oldalt.')],
            ];
        });
    }
}
