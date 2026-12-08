<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TrialRequestReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $requestId)
    {
        $this->onConnection('database')->onQueue('trial-notifications')->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject(__('trial.alert'))->line(__('trial.alert').' #'.$this->requestId)
            ->action(__('trial.requests'), route('filament.super.resources.trial-requests.index'));
    }
}
