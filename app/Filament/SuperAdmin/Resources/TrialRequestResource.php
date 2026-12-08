<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\TrialRequestResource\Pages\ListTrialRequests;
use App\Models\TrialRequest;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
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
            ->recordActions([EditAction::make()->schema([
                Select::make('status')->label(__('trial.status'))->options(fn (TrialRequest $record): array => $record->open_email === null ? array_intersect_key($statuses, array_flip(['created', 'rejected'])) : $statuses)->required()->in(TrialRequest::STATUSES),
            ])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTrialRequests::route('/')];
    }
}
