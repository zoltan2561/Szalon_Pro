<?php

namespace App\Filament\SuperAdmin\Resources\TenantResource\Pages;

use App\Filament\SuperAdmin\Resources\TenantResource;
use App\Models\Salon;
use App\Models\Tenant;
use App\Services\SalonRegionalSettings;
use App\Services\TenantContext;
use App\Services\TenantProvisioner;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $regional = app(TenantContext::class)->run($this->getRecord(), fn (): array => app(SalonRegionalSettings::class)->current(Salon::current()));

        return array_intersect_key($data, array_flip(['name', 'domain', 'status'])) + $regional;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        abort_unless($record instanceof Tenant, 404);

        return DB::transaction(function () use ($record, $data): Model {
            app(TenantProvisioner::class)->update($record, ['name' => $data['name'], 'status' => $record->status]);
            TenantResource::saveRegionalSettings($record, $data);

            return $record->refresh();
        });
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Az ügyfélpéldány beállításai elmentve.';
    }
}
