<?php

namespace Tests\Feature;

use App\Models\Salon;
use App\Models\Service;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoOwnerJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_demo_offers_guest_and_owner_paths_without_replacing_the_guest_home(): void
    {
        Salon::factory()->create(['demo' => true]);
        Service::factory()->create(['name' => 'Próba hajvágás']);
        config()->set('salon.demo_hub', true);
        config()->set('salon.demo_urls', ['salon' => 'https://hair.example.test', 'barber' => 'https://barber.example.test', 'nails' => 'https://nails.example.test']);
        config()->set('salon.contact_url', 'https://example.test/kapcsolat');

        $this->get(route('home'))->assertOk()
            ->assertSee('data-demo-hub', false)
            ->assertSee('href="'.route('home', ['view' => 'guest']).'"', false)
            ->assertSee('href="'.route('admin.today').'"', false)
            ->assertSee('href="https://barber.example.test"', false)
            ->assertSee('href="https://nails.example.test"', false)
            ->assertSee('tipus=order&amp;termek=szalonpro&amp;csomag=monthly', false);

        $this->get(route('home', ['view' => 'guest']))->assertOk()
            ->assertDontSee('data-demo-hub', false)->assertSee('Próba hajvágás');
        $this->get(route('admin.today'))->assertRedirect(route('login'));
    }

    public function test_hub_owner_links_use_the_demo_origin_and_named_login_path(): void
    {
        Salon::factory()->create(['demo' => true]);
        config(['salon.demo_hub' => true, 'salon.demo_urls' => [
            'salon' => 'https://hair.example.test',
            'barber' => 'https://barber.example.test:8443/?view=guest',
            'nails' => 'https://nails.example.test/public?lang=hu#sample',
        ]]);

        $this->get(route('home'))->assertOk()
            ->assertSee('href="https://barber.example.test:8443/belepes#demo-access"', false)
            ->assertSee('href="https://nails.example.test/belepes#demo-access"', false);
    }

    public function test_hub_uses_the_showroom_type_system_and_four_daily_steps(): void
    {
        Salon::factory()->create(['demo' => true]);
        config(['salon.demo_hub' => true]);

        $html = $this->get(route('home'))->assertOk()
            ->assertSee('showroom-system.css')
            ->assertSee('showroom-hub.css')
            ->assertDontSee('fonts.css')
            ->assertDontSee('premium.css')
            ->assertSee('day-calendar.webp')
            ->assertDontSee('guest-waitlist.webp')
            ->getContent();

        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $this->assertCount(4, $document->querySelectorAll('.showroom-timeline li'));
        $this->assertCount(3, $document->querySelectorAll('.showroom-screens img, .showroom-screens [role="img"]'));
        $this->assertCount(1, $document->querySelectorAll('h1'));
    }

    public function test_customer_sites_keep_their_brand_even_if_the_hub_setting_is_enabled(): void
    {
        Salon::factory()->create(['demo' => false, 'name' => 'Saját Fodrászatom']);
        Service::factory()->create();
        config()->set('salon.demo_hub', true);

        $this->get(route('home'))->assertOk()->assertSee('Saját Fodrászatom')
            ->assertDontSee('data-demo-hub', false)->assertDontSee('Tulajdonosi bemutató');
    }

    public function test_booking_trial_keeps_the_current_industry_and_offers_explicit_demo_navigation(): void
    {
        Salon::factory()->create(['demo' => true]);
        Service::factory()->create();
        config()->set('salon.demo_urls', ['salon' => 'https://hair.example.test', 'barber' => 'https://barber.example.test', 'nails' => 'https://nails.example.test']);

        $this->get(route('booking.form'))->assertOk()
            ->assertSee('class="demo-style-nav"', false)
            ->assertSee('Vissza a bemutatóhoz');
    }
}
