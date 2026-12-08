<?php

namespace App\Filament\SuperAdmin\Resources\TenantResource\Pages;

use App\Filament\SuperAdmin\Resources\TenantOnboardingActions;
use App\Filament\SuperAdmin\Resources\TenantResource;
use Filament\Resources\Pages\ViewRecord;

class ViewTenant extends ViewRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [...TenantResource::supportActions(), TenantOnboardingActions::applyTemplate()];
    }
}
