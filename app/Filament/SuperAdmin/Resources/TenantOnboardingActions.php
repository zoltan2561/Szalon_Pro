<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Models\Salon;
use App\Models\Service;
use App\Models\Tenant;
use App\Services\OwnerInvitations;
use App\Services\SalonSetup;
use App\Services\TenantContext;
use App\Services\TenantHostProbe;
use App\Services\TenantReachability;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class TenantOnboardingActions
{
    public static function applyTemplate(): Action
    {
        return Action::make('applyServiceTemplate')->label('Szakági sablon alkalmazása')
            ->requiresConfirmation()
            ->visible(fn (Tenant $record): bool => TenantReachability::canCheck($record) && ! Service::withoutGlobalScopes()->where('tenant_id', $record->id)->exists())
            ->authorize(fn (Tenant $record): bool => TenantResource::canEdit($record))
            ->action(function (Tenant $record): void {
                abort_unless(TenantReachability::canCheck($record), 403);
                app(TenantContext::class)->run($record, fn () => DB::transaction(function (): void {
                    $salon = Salon::query()->lockForUpdate()->firstOrFail();
                    if (! Service::exists()) {
                        app(SalonSetup::class)->applyTemplate($salon, $salon->theme);
                    }
                }));
            });
    }

    public static function check(): Action
    {
        return Action::make('checkReachability')
            ->label('Elérhetőség ellenőrzése')
            ->visible(fn (Tenant $record): bool => TenantReachability::canCheck($record))
            ->authorize(fn (Tenant $record): bool => TenantResource::canEdit($record))
            ->action(function (Tenant $record): void {
                $status = app(TenantHostProbe::class)->check($record);
                $notice = Notification::make()->title(TenantReachability::label($status))->body(TenantReachability::guidance($status));
                ($status === 'ready' ? $notice->success() : $notice->warning())->send();
            });
    }

    public static function invite(): Action
    {
        return self::invitationAction('sendOwnerInvitation')
            ->label(fn (Tenant $record): string => $record->invite_sent_at ? 'Meghívó újraküldése' : 'Meghívó küldése')
            ->modalDescription('A meghívó 7 napig érvényes. Küldés után a korábbi link lejár.')
            ->modalSubmitActionLabel('Meghívó küldése')
            ->fillForm(fn (Tenant $record): array => ['recipient' => OwnerInvitations::ownerQuery($record)->value('email'), 'login' => 'keep'])
            ->schema([
                TextInput::make('recipient')->label('Címzett e-mail-címe')->email()->required()->maxLength(200),
                Radio::make('login')->label('Belépési e-mail-cím')->options([
                    'keep' => 'Csak erre a címre küldd a levelet. A tulajdonos belépési e-mail-címe nem változik.',
                    'update' => 'Ez legyen a tulajdonos belépési e-mail-címe is.',
                ])->required()->in(['keep', 'update']),
            ])
            ->action(function (Tenant $record, array $data, Schema $schema, Action $action): void {
                try {
                    app(OwnerInvitations::class)->send($record, $data['recipient'], $data['login'] === 'update');
                } catch (ValidationException $exception) {
                    if (isset($exception->errors()['recipient'])) {
                        throw ValidationException::withMessages([$schema->getStatePath().'.recipient' => $exception->errors()['recipient']]);
                    }
                    Notification::make()->danger()->title('A meghívót nem sikerült elküldeni.')->body($exception->validator->errors()->first())->send();
                    $action->halt();
                }

                $record->refresh();
                Notification::make()->success()->title('A meghívót elküldtük a megadott címre.')->send();
            });
    }

    public static function showLink(): Action
    {
        return self::invitationAction('showOwnerInvitationLink')
            ->label('Meghívó link megjelenítése')
            ->modalDescription(fn (Action $action): string => filled($action->getRawData()['invite_url'] ?? null)
                ? '7 napig érvényes, egyszer használható. Bezárás előtt másold ki a linket.'
                : 'Új meghívó link készül. A korábbi link lejár, levélküldés nem történik.')
            ->modalSubmitActionLabel('Link létrehozása')
            ->modalSubmitAction(fn (Action $action, Component $livewire): Action|false => filled($livewire->getMountedAction()?->getRawData()['invite_url'] ?? null) ? false : $action)
            ->modalCancelActionLabel('Bezárás')
            ->schema([
                TextInput::make('invite_url')->label('Meghívó link')->readOnly()->dehydrated(false)
                    ->visible(fn (Get $get): bool => filled($get('invite_url')))->copyable(),
            ])
            ->action(function (Tenant $record, Action $action): void {
                if (blank($action->getRawData()['invite_url'] ?? null)) {
                    try {
                        $link = app(OwnerInvitations::class)->generateLink($record, auth()->user());
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title($exception->validator->errors()->first())->send();
                        $action->cancel();
                    }
                    $action->fillData(['invite_url' => $link]);
                }
                $action->halt();
            });
    }

    private static function invitationAction(string $name): Action
    {
        return Action::make($name)
            ->visible(fn (Tenant $record): bool => ! $record->invite_accepted_at && TenantReachability::canCheck($record))
            ->disabled(fn (Tenant $record): bool => $record->reachability_status !== 'ready')
            ->authorize(fn (Tenant $record): bool => TenantResource::canEdit($record));
    }
}
