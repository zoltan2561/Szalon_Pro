<?php

namespace Tests\Feature;

use App\Models\Salon;
use App\Models\Service;
use App\Models\User;
use App\Services\TenantContext;
use App\Services\TenantProvisioner;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalonPreparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_sharing_uses_tenant_canonical_and_public_fields(): void
    {
        Salon::factory()->create(['demo' => true]);
        $tenant = app(TenantProvisioner::class)->create('kozmetika', 'Kozmetika', 'private@example.test');
        app(TenantContext::class)->run($tenant, function (): void {
            Salon::current()->update([
                'published' => true, 'address' => '4833 Tiszaadony, Minta utca 1.',
                'about' => 'Szemöldökformázás és arcápolás.', 'phone' => '', 'hero_image' => 'branding/hero.webp',
            ]);
            Service::factory()->create();
        });

        foreach (['/', '/foglalas'] as $path) {
            $html = $this->get($tenant->url().$path.'?lang=hu')->assertOk()->getContent();
            $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
            $schema = json_decode($document->querySelector('script[type="application/ld+json"]')->textContent, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('BeautySalon', $schema['@type']);
            $this->assertSame('https://schema.org', $schema['@context']);
            $this->assertArrayNotHasKey('telephone', $schema);
            $this->assertSame('4833 Tiszaadony, Minta utca 1.', $schema['address']);
            $this->assertSame(rtrim($tenant->url().$path, '/'), rtrim($document->querySelector('link[rel=canonical]')->getAttribute('href'), '/'));
            $this->assertStringEndsWith('/branding/hero.webp', $schema['image']);
            $this->assertSame('Kozmetika · Tiszaadony', $document->querySelector('meta[property="og:title"]')->getAttribute('content'));
            $description = $document->querySelector('meta[name=description]')->getAttribute('content');
            $this->assertSame($description, $document->querySelector('meta[property="og:description"]')->getAttribute('content'));
            $this->assertGreaterThanOrEqual(110, mb_strlen($description));
            $this->assertLessThanOrEqual(160, mb_strlen($description));
        }
    }

    public function test_new_customer_has_no_invented_opening_hours_or_public_owner_email(): void
    {
        Salon::factory()->create(['demo' => true]);
        $tenant = app(TenantProvisioner::class)->create('judit', 'Judit Fodrászat', 'owner@example.test');

        app(TenantContext::class)->run($tenant, function (): void {
            $this->assertSame([], Salon::current()->opening_hours);
            $this->assertSame('', Salon::current()->email);
            $this->assertSame('owner@example.test', User::sole()->email);
        });

        $this->get($tenant->url().'/')->assertOk()
            ->assertSee('Hamarosan nyitunk')
            ->assertSee('Judit Fodrászat')
            ->assertDontSee('/foglalas')
            ->assertDontSee('owner@example.test')
            ->assertDontSee('Zárva')
            ->assertDontSee('mailto:', false);
        $this->get($tenant->url().'/foglalas')->assertOk()->assertSee('Hamarosan nyitunk')->assertDontSee('keresd a szalont az elérhetőségein');
        $this->get($tenant->url().'/adatkezeles')->assertNotFound();
    }

    public function test_owner_can_reach_setup_guide_in_both_admin_entry_points(): void
    {
        Salon::factory()->create(['demo' => true]);
        $tenant = app(TenantProvisioner::class)->create('judit', 'Judit Fodrászat', 'owner@example.test');
        $owner = app(TenantContext::class)->run($tenant, fn (): User => User::sole());

        $this->actingAs($owner)->get($tenant->url().'/szalon-admin')->assertRedirect($tenant->url().'/admin');
        $this->get($tenant->url().'/admin')->assertOk()
            ->assertSee(__('launch.resume'))->assertSee(__('launch.remaining', ['count' => 6]));
        $this->get($tenant->url().'/admin/inditas')->assertOk()
            ->assertSee(__('launch.services'))->assertSee(__('launch.hours'))->assertSee(__('launch.staff'));
        $this->get($tenant->url().'/')->assertOk()->assertSee('id="rolunk"', false)->assertDontSee('Hamarosan nyitunk');
        $this->get($tenant->url().'/admin/google-naptar')->assertOk()->assertSee('Előbb vegyél fel aktív szakembert');
    }

    public function test_ready_customer_has_no_launch_prompt_without_calendar_connection(): void
    {
        Salon::factory()->create(['demo' => false, 'published' => true]);
        Service::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'owner']))->get('/admin')->assertOk()
            ->assertDontSee(__('launch.resume'))->assertDontSee('class="launch-badge"', false);
    }

    public function test_existing_demo_keeps_its_opening_hours_and_has_no_new_setup_checklist(): void
    {
        Salon::factory()->create(['demo' => true]);
        $owner = User::factory()->create(['role' => 'owner']);
        $this->get('/')->assertOk()->assertSee('09:00–18:00')->assertDontSee('A nyitvatartás hamarosan elérhető.');
        $this->actingAs($owner)->get('/admin')->assertOk()->assertDontSee('A szalonod indulási teendői');
    }
}
