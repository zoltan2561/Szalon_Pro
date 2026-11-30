<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Models\Tenant;
use App\Services\OwnerInvitations;
use App\Services\TenantReachability;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class TenantOnboardingActions
{
    public static function check(): Action
    {
        return Action::make('checkReachability')
            ->label('Elérhetőség ellenőrzése')
            ->visible(fn (Tenant $record): bool => TenantReachability::canCheck($record))
            ->authorize(fn (Tenant $record): bool => TenantResource::canEdit($record))
            ->action(function (Tenant $record): void {
                $status = app(TenantReachability::class)->check($record);
                $notice = Notification::make()->title(TenantReachability::label($status))->body(TenantReachability::guidance($status));
                ($status === 'ready' ? $notice->success() : $notice->warning())->send();
            });
    }

    public static function invite(): Action
    {
        return Action::make('sendOwnerInvitation')
            ->label(fn (Tenant $record): string => $record->invite_sent_at ? 'Meghívó újraküldése' : 'Meghívó küldése')
            ->visible(fn (Tenant $record): bool => ! $record->invite_accepted_at && TenantReachability::canCheck($record))
            ->disabled(fn (Tenant $record): bool => $record->reachability_status !== 'ready')
            ->authorize(fn (Tenant $record): bool => TenantResource::canEdit($record))
            ->requiresConfirmation()
            ->modalDescription('A tulajdonos 7 napig érvényes jelszóbeállító linket kap. Az új meghívó a korábbi linket felváltja.')
            ->action(function (Tenant $record): void {
                try {
                    app(OwnerInvitations::class)->send($record);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title('A meghívót nem sikerült elküldeni.')->body($exception->validator->errors()->first())->send();

                    return;
                }

                $record->refresh();
                Notification::make()->success()->title('A meghívót elküldtük a tulajdonosnak.')->send();
            });
    }
}
