<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\OutboxMessage;
use App\Models\Salon;
use App\Models\Service;
use App\Models\WaitlistEntry;
use App\Models\WaitlistOffer;
use App\Services\NotificationSender;
use App\Services\OperationsHealth;
use App\Services\SmsNotificationSender;
use App\Services\WaitlistOffers;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestCommunicationLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_ukrainian_booking_persists_its_language_for_future_mail_sms_and_calendar_downloads(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-16T06:00:00Z'));
        Salon::factory()->create(['enabled_locales' => ['hu', 'uk'], 'currency' => 'UAH', 'features' => ['sms' => true], 'email' => '']);
        config(['mail.default' => 'array', 'services.sms' => ['provider' => 'twilio', 'account_sid' => 'AC'.str_repeat('a', 32), 'auth_token' => 'test-only', 'sender' => '+36111111111']]);
        Http::fake(['https://api.twilio.com/*' => Http::response(['sid' => 'SM'.str_repeat('b', 32)], 201)]);
        $service = Service::factory()->create();
        $this->post(route('booking.store', ['lang' => 'uk']), [
            'service_id' => $service->id, 'slot' => $service->staff->first()->id.'|2026-10-19T10:00:00+02:00',
            'name' => 'Олена & Co', 'email' => 'guest@example.test', 'phone' => '+36301234567', 'sms_opt_in' => true,
            'request_key' => (string) Str::uuid(), 'terms' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect(route('booking.success'));

        $booking = Booking::sole();
        $this->assertSame('uk', $booking->locale);
        $this->assertSame('uk', $booking->guest->locale);
        $this->travelTo($booking->starts_at->subHour());
        $this->assertSame(2, app(NotificationSender::class)->sendDue());
        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $emails = $transport->messages()->map(fn ($sent) => $sent->getOriginalMessage());
        $this->assertStringContainsString('Підтвердження запису', $emails[0]->getSubject());
        $this->assertStringContainsString('Олена & Co', $emails[0]->getTextBody());
        $this->assertStringContainsString('Олена &amp; Co', $emails[0]->getHtmlBody());
        $this->assertStringContainsString('Ваш запис підтверджено', $emails[0]->getTextBody());
        $this->assertStringContainsString('Нагадування про ваш запис', $emails[1]->getSubject());
        $this->assertStringContainsString('lang="uk"', $emails[1]->getHtmlBody());
        $this->assertStringContainsString('₴', $emails[1]->getHtmlBody());
        $this->assertStringContainsString('lang=uk', $emails[1]->getTextBody());

        $this->assertSame(1, app(SmsNotificationSender::class)->sendDue());
        Http::assertSent(fn (Request $request): bool => str_contains($request['Body'], 'нагадуємо про запис'));
        $this->get(route('booking.calendar', ['token' => $booking->manage_token, 'lang' => 'hu']))->assertOk()->assertSee('Майстер', false);
        $this->assertSame('hu', app()->getLocale());
    }

    public function test_legacy_booking_mail_uses_hungarian_even_if_worker_is_english(): void
    {
        Salon::factory()->create(['enabled_locales' => ['hu', 'en'], 'default_locale' => 'en']);
        OutboxMessage::factory()->create();
        app()->setLocale('en');
        config(['mail.default' => 'array']);

        $this->assertSame(1, app(NotificationSender::class)->sendDue());

        $email = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertStringContainsString('A foglalásod visszaigazolva', $email->getHtmlBody());
        $this->assertSame('en', app()->getLocale());
    }

    public function test_waitlist_request_carries_its_language_through_offer_and_booking(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-19T06:00:00Z'));
        Salon::factory()->create(['enabled_locales' => ['en', 'hu'], 'features' => ['waitlist' => true, 'waitlist_auto' => true]]);
        $service = Service::factory()->create();
        config(['mail.default' => 'array']);
        $this->partialMock(OperationsHealth::class)->shouldReceive('mailReady')->andReturnTrue();
        $this->post(route('waitlist.store', ['lang' => 'en']), [
            'name' => 'Client', 'email' => 'waitlist@example.test', 'service_id' => $service->id, 'preferred_date' => '2026-10-20',
            'preferred_until' => '2026-10-22', 'notify_consent' => 1,
        ])->assertSessionHasNoErrors();
        $entry = WaitlistEntry::sole();
        $this->assertSame('en', $entry->locale);
        $this->assertSame('en', $entry->guest->locale);

        $offers = app(WaitlistOffers::class);
        $this->assertSame(1, $offers->prepare());
        $this->assertSame(1, $offers->sendDue());
        $mail = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertStringContainsString('An appointment is available', $mail->getSubject());
        $this->assertStringContainsString('lang=en', $mail->getTextBody());
        $offer = WaitlistOffer::sole();

        $this->post(route('waitlist.accept', ['token' => $offer->manage_token, 'lang' => 'hu']), ['terms' => 1])->assertSessionHasNoErrors();
        $this->assertSame('en', Booking::sole()->locale);
    }
}
