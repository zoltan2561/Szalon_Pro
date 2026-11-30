<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\OutboxMessage;
use App\Models\Salon;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Traits\Localizable;

class NotificationSender
{
    use Localizable;

    private int $failures = 0;

    public function failedCount(): int
    {
        return $this->failures;
    }

    public function sendDue(): int
    {
        $this->failures = 0;
        OutboxMessage::where('status', 'sending')->where('updated_at', '<', now()->subMinutes(5))
            ->update(['status' => 'retry', 'error_code' => 'InterruptedSend', 'scheduled_at' => now()]);
        $count = 0;
        $ids = OutboxMessage::whereIn('status', ['pending', 'retry'])->where('scheduled_at', '<=', now())->orderBy('id')->limit(100)->pluck('id');
        foreach ($ids as $id) {
            $message = $this->claim($id);
            if (! $message) {
                continue;
            }
            $booking = Booking::with('guest', 'staff')->findOrFail($message->booking_id);
            $recipients = $message->kind === 'new_booking' ? app(BookingInbox::class)->businessRecipients($booking) : array_filter([$booking->guest->email]);
            if (! $this->current($message, $booking) || $recipients === []) {
                $this->finish($message, ['status' => 'obsolete']);

                continue;
            }
            try {
                $transport = config('mail.mailers.'.config('mail.default').'.transport');
                if (in_array($transport, ['log', 'failover', 'roundrobin'])) {
                    throw new \LogicException('Private links require a direct, non-logging transport.');
                }
                $unsubscribeUrl = $message->kind === 'review' ? app(ReviewRequests::class)->unsubscribeUrl($booking->guest, $booking->locale) : null;
                $view = match ($message->kind) {
                    'review' => 'emails.review',
                    'new_booking' => 'emails.new-booking',
                    default => 'emails.booking',
                };
                $cancellation = $message->kind === 'cancelled' ? $booking->events()->where('action', 'cancel')->latest('id')->first() : null;
                $guestCancelled = $cancellation && $cancellation->actor_id === null;
                $locale = MessageLocale::stored($message->kind === 'new_booking' ? Salon::current()->default_locale : $booking->locale);
                $this->withLocale($locale, fn () => Mail::send(['html' => $view, 'text' => $view.'-text'], ['booking' => $booking, 'salon' => Salon::current(), 'kind' => $message->kind, 'unsubscribeUrl' => $unsubscribeUrl, 'guestCancelled' => $guestCancelled], function (Message $mail) use ($booking, $message, $unsubscribeUrl, $recipients): void {
                    $mail->to($recipients)->subject(__('notifications.subject_'.$message->kind).' – '.Salon::current()->name);
                    $mail->from(config('mail.from.address'), Salon::current()->name);
                    if (filled(Salon::current()->email)) {
                        $mail->replyTo(Salon::current()->email, Salon::current()->name);
                    }
                    $mail->getSymfonyMessage()->getHeaders()->addIdHeader('Message-ID', 'booking-'.$booking->id.'-'.$message->revision.'-'.$message->kind.'@'.parse_url(config('app.url'), PHP_URL_HOST));
                    if ($unsubscribeUrl) {
                        $mail->getSymfonyMessage()->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$unsubscribeUrl.'>');
                        $mail->getSymfonyMessage()->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
                    }
                }));
                $this->finish($message, ['status' => 'sent', 'sent_at' => now(), 'error_code' => null]);
                $count++;
            } catch (\Throwable $e) {
                $obsolete = ! $this->current($message, $booking->fresh());
                if (! $obsolete) {
                    $this->failures++;
                }
                $this->finish($message, ['status' => $obsolete ? 'obsolete' : ($message->attempts >= 5 ? 'failed' : 'retry'), 'error_code' => class_basename($e), 'scheduled_at' => now()->addMinutes(2 ** $message->attempts)]);
            }
        }

        return $count;
    }

    private function claim(int $id): ?OutboxMessage
    {
        return DB::transaction(function () use ($id): ?OutboxMessage {
            Salon::whereKey(Salon::current()->id)->increment('lock_version');
            $message = OutboxMessage::lockForUpdate()->findOrFail($id);
            if (! in_array($message->status, ['pending', 'retry']) || $message->scheduled_at->isFuture()) {
                return null;
            }
            if (! $this->current($message, $message->booking)) {
                $message->update(['status' => 'obsolete']);

                return null;
            }
            if ($message->attempts >= 5) {
                $message->update(['status' => 'failed']);
                $this->failures++;

                return null;
            }
            $message->update(['status' => 'sending', 'attempts' => $message->attempts + 1]);

            return $message;
        }, 5);
    }

    public function current(OutboxMessage $message, Booking $booking): bool
    {
        if ($message->kind === 'new_booking') {
            return $booking->status === 'confirmed';
        }
        if ($message->kind === 'review') {
            return $message->revision === $booking->revision && app(ReviewRequests::class)->eligible($booking, $booking->guest);
        }

        return $message->revision === $booking->revision && ($message->kind !== 'reminder' || ($booking->status === 'confirmed' && $booking->starts_at->isFuture()));
    }

    private function finish(OutboxMessage $message, array $values): void
    {
        OutboxMessage::whereKey($message->id)->where('status', 'sending')->where('attempts', $message->attempts)->update($values);
    }
}
