<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DemoOrderJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_hub_offers_one_demo_entry_and_an_order_instead_of_a_trial(): void
    {
        Notification::fake();
        $this->demo(['salon.trial_requests' => true, 'tenancy.central_domains' => ['localhost']]);
        $this->get('/')->assertOk()
            ->assertSee('data-sample-time="14:30"', false)
            ->assertSee('Hajnal Luca · 60 '.__('booking.min').' · 12 000 Ft')
            ->assertSee('Kovács Bence · 30 '.__('booking.min').' · 6 500 Ft')
            ->assertSee('Nagy Lili · 60 '.__('booking.min').' · 8 500 Ft')
            ->assertSee('Demó megnyitása')->assertSee('id="megrendeles"', false)->assertSee('href="#megrendeles"', false)
            ->assertSee('SzalonPRO havidíjas csomag')->assertSee('4 900 Ft / hó, bevezetési díj nélkül')
            ->assertSee('A saját foglalóoldalad csak a megrendelés visszaigazolása után készül el.')
            ->assertDontSee('Próba igénylése')->assertDontSee('Kérj próbát');
        $this->post('/proba', ['name' => 'Teszt Stúdió', 'slug' => 'rendeles', 'theme' => 'nails', 'email' => 'owner@example.test', 'consent' => '1'])
            ->assertRedirect(route('home').'#megrendeles');
        $this->assertDatabaseHas('trial_requests', ['slug' => 'rendeles', 'theme' => 'nails']);
    }

    public function test_order_and_trial_wording_is_localised_without_trial_terms(): void
    {
        foreach (['hu' => '/próba/iu', 'en' => '/trial/i', 'uk' => '/проб/iu'] as $locale => $trialWord) {
            foreach (['title', 'intro', 'submit', 'consent', 'next', 'requests', 'alert'] as $key) {
                $text = trans('trial.'.$key, [], $locale);
                $this->assertNotSame('trial.'.$key, $text);
                $this->assertDoesNotMatchRegularExpression($trialWord, $text, $locale.'.'.$key);
            }
            $this->assertNotSame('hub.hero.open_demo', trans('hub.hero.open_demo', [], $locale));
            $this->assertNotSame('booking.demo_owner_follow', trans('booking.demo_owner_follow', [], $locale));
        }
    }

    public function test_demo_booking_leads_to_the_read_only_calendar_on_the_booking_day_and_then_to_ordering(): void
    {
        $this->demo();
        $booking = Booking::factory()->create(['starts_at' => '2026-12-18 09:00:00', 'ends_at' => '2026-12-18 10:00:00', 'busy_from' => '2026-12-18 09:00:00', 'busy_until' => '2026-12-18 10:15:00']);
        $day = $booking->starts_at->setTimezone(Salon::current()->timezone)->toDateString();
        $this->withSession(['last_booking' => $booking->id])->get(route('booking.success'))->assertOk()
            ->assertSee('name="destination" value="admin.calendar"', false)
            ->assertSee('name="date" value="'.$day.'"', false)
            ->assertSee('data-demo-order', false)->assertSee('utm_campaign=success', false)->assertSee('termek=szalonpro', false);

        $this->post('/demo-belepes', ['destination' => 'admin.calendar', 'date' => $day])
            ->assertRedirect(route('admin.calendar', ['date' => $day]));
        $this->get(route('admin.calendar', ['date' => $day]))->assertOk()
            ->assertSee('data-demo-calendar-booking', false)
            ->assertSee(route('admin.booking', $booking));
        $this->get(route('admin.calendar', ['date' => '2026-12-19']))->assertOk()
            ->assertDontSee('data-demo-calendar-booking', false);
        $this->post('/admin/foglalas', [])->assertForbidden();
        $this->post('/kilepes');

        foreach (['2026-02-31', '2026-12-18&x=1', 'tomorrow'] as $invalid) {
            $this->post('/demo-belepes', ['destination' => 'admin.calendar', 'date' => $invalid])->assertRedirect(route('admin.calendar'));
            $this->post('/kilepes');
        }
        $this->post('/demo-belepes', ['destination' => 'admin.guests', 'date' => $day])->assertRedirect(route('admin.guests'));
    }

    public function test_live_salon_success_page_has_no_demo_controls_or_order_prompt(): void
    {
        Salon::factory()->create(['demo' => false, 'published' => true]);
        config(['salon.demo_viewer_enabled' => true]);
        $booking = Booking::factory()->create();
        $this->withSession(['last_booking' => $booking->id])->get(route('booking.success'))->assertOk()
            ->assertDontSee('data-demo-follow', false)->assertDontSee('data-demo-order', false)
            ->assertDontSee('demo-belepes', false);
        $this->post('/demo-belepes', ['destination' => 'admin.calendar'])->assertNotFound();
        $this->assertGuest();
    }

    /** @param array<string, mixed> $config */
    private function demo(array $config = []): void
    {
        Salon::factory()->create(['demo' => true, 'theme' => 'salon', 'published' => true]);
        config($config + ['salon.demo_hub' => true, 'salon.demo_viewer_enabled' => true,
            'salon.demo_urls' => ['salon' => 'https://szalon.pro/', 'barber' => 'https://barber.szalon.pro/', 'nails' => 'https://nails.szalon.pro/']]);
        User::factory()->create(['email' => 'demo@example.test', 'role' => 'owner', 'is_demo_viewer' => true]);
    }
}
