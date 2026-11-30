<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Salon;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoTenantReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_hosts_get_independent_repeatable_calendars_and_refresh_skips_customers(): void
    {
        config(['tenancy.base_domain' => 'example.test', 'tenancy.demo_domains' => ['barber.example.test', 'nails.example.test']]);
        Salon::factory()->create(['name' => 'Valódi szalon', 'demo' => false]);
        $guest = Guest::factory()->create();
        $this->artisan('salon:install-demo-tenants')->assertSuccessful();
        $this->artisan('salon:install-demo-tenants')->assertSuccessful();
        $this->assertDatabaseCount('tenants', 3);
        $this->artisan('salon:refresh-demos')->assertSuccessful();
        $this->assertSame(0, Booking::count());
        $this->assertSame($guest->id, Guest::sole()->id);
        foreach (['barber', 'nails'] as $style) {
            $tenant = Tenant::where('slug', $style)->sole();
            app(TenantContext::class)->run($tenant, function () use ($style): void {
                $this->assertSame($style, Salon::current()->theme);
                $this->assertTrue(Booking::whereFuture('starts_at')->exists());
            });
            $this->get($tenant->url())->assertOk()->assertSee($tenant->name)->assertDontSee('Valódi szalon');
        }
    }
}
