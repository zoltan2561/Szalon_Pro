<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingLocaleFlowTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<array{string, string, string, string, string}> */
    public static function languages(): array
    {
        return [
            ['hu', 'Foglalás véglegesítése', 'Várunk szeretettel!', 'Igen, lemondom a foglalást', 'Lemondva'],
            ['en', 'Confirm booking', 'We look forward to seeing you!', 'Yes, cancel my booking', 'Cancelled'],
            ['uk', 'Підтвердити запис', 'Чекаємо на вас!', 'Так, скасувати мій запис', 'Скасовано'],
        ];
    }

    #[DataProvider('languages')]
    public function test_guest_can_book_manage_and_cancel_in_the_selected_language(string $locale, string $submit, string $success, string $cancel, string $cancelled): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-16T06:00:00Z'));
        Salon::factory()->create(['enabled_locales' => ['hu', 'en', 'uk'], 'currency' => 'UAH']);
        $service = Service::factory()->create();
        $staff = $service->staff()->firstOrFail();

        $this->get(route('booking.form', ['lang' => $locale]))->assertOk()->assertSee($submit)->assertSee('₴')
            ->assertDontSee('booking.confirm_booking')->assertSee('id="booking-translations"', false);
        $this->post(route('booking.store'), ['service_id' => $service->id, 'slot' => $staff->id.'|2026-10-19T10:00:00+02:00',
            'name' => 'Alex', 'email' => 'alex@example.test', 'terms' => 1, 'request_key' => Str::uuid()->toString(),
        ])->assertRedirect(route('booking.success'));
        $booking = Booking::sole();
        $this->assertSame($locale, $booking->locale);
        $this->get(route('booking.success'))->assertOk()->assertSee($success);
        $this->get(route('booking.manage', $booking->manage_token))->assertOk()->assertSee($cancel);
        $this->post(route('booking.update', $booking->manage_token), ['action' => 'cancel', 'revision' => $booking->revision])->assertSessionHasNoErrors();
        $this->get(route('booking.manage', $booking->manage_token))->assertOk()->assertSee($cancelled);
    }
}
