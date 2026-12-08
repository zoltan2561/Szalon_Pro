<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\TrialRequestResource\Pages\ListTrialRequests;
use App\Models\TrialRequest;
use App\Services\TenantProvisioner;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use UnitEnum;

class TrialRequestResource extends Resource
{
    protected static ?string $model = TrialRequest::class;

    protected static bool $isScopedToTenant = false;

    public static function getPluralModelLabel(): string
    {
        return __('trial.requests');
    }

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        return in_array($action, ['viewAny', 'view', 'update'], true) ? TenantResource::getAuthorizationResponse($action) : Response::deny();
    }

    public static function table(Table $table): Table
    {
        $statuses = __('trial.statuses');

        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('name')->label(__('trial.name'))->searchable(),
            TextColumn::make('slug')->label(__('trial.slug')),
            TextColumn::make('email')->label(__('trial.email'))->searchable(),
            TextColumn::make('phone')->label(__('trial.phone')),
            TextColumn::make('theme')->label(__('trial.theme'))->formatStateUsing(fn (string $state): string => __('trial.themes.'.$state)),
            TextColumn::make('status')->label(__('trial.status'))->formatStateUsing(fn (string $state): string => __('trial.statuses.'.$state)),
        ])->filters([SelectFilter::make('status')->label(__('trial.status'))->options($statuses)])
            ->recordActions([
                Action::make('createTenant')->label(__('trial.create_tenant'))->requiresConfirmation()
                    ->authorize(fn (TrialRequest $record): bool => self::canEdit($record))
                    ->visible(fn (TrialRequest $record): bool => in_array($record->status, ['new', 'contacted'], true) && ! $record->tenant_id)
                    ->action(function (TrialRequest $record, Component $livewire): void {
                        try {
                            $tenant = app(TenantProvisioner::class)->fromTrial($record);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title($exception->validator->errors()->first())->send();

                            return;
                        }
                        $livewire->redirect(TenantResource::getUrl('view', ['record' => $tenant]));
                    }),
                EditAction::make()->visible(fn (TrialRequest $record): bool => in_array($record->status, ['new', 'contacted'], true))
                    ->schema([Select::make('status')->label(__('trial.status'))->options(array_intersect_key($statuses, array_flip(['new', 'contacted', 'rejected'])))->required()->in(['new', 'contacted', 'rejected'])])
                    ->using(function (TrialRequest $record, array $data): TrialRequest {
                        return DB::transaction(function () use ($record, $data): TrialRequest {
                            $record = TrialRequest::lockForUpdate()->findOrFail($record->id);
                            abort_unless(in_array($record->status, ['new', 'contacted'], true), 409);
                            $record->update(['status' => $data['status']]);

                            return $record;
                        });
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTrialRequests::route('/')];
    }
}
