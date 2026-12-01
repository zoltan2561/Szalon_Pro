<?php

namespace App\Filament\SuperAdmin\Resources\TenantResource\Pages;

use App\Filament\SuperAdmin\Resources\TenantResource;
use App\Services\TenantProvisioner;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $tenant = app(TenantProvisioner::class)->create($data['slug'], $data['name'], $data['admin_email'], $data['owner_name'] ?? null, $data['theme'] ?? 'salon');
            TenantResource::saveRegionalSettings($tenant, $data);

            return $tenant;
        });
    }

    protected function getRedirectUrl(): string
    {
        return TenantResource::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Az ügyfélpéldány elkészült.';
    }
}
