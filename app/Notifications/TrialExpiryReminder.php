<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TrialExpiryReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $salonName, public int $days, public int $tenantId)
    {
        $this->onConnection('database')->onQueue('trial-notifications')->beforeCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject(__('subscription.reminder'))->line(__('subscription.body', ['name' => $this->salonName, 'days' => $this->days]))->action(__('subscription.title'), route('filament.super.resources.tenants.view', ['record' => $this->tenantId]));
    }
}
