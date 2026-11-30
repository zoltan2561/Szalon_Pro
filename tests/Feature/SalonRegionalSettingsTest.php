<?php

namespace Tests\Feature;

use App\Filament\SuperAdmin\Resources\TenantResource\Pages\CreateTenant;
use App\Filament\SuperAdmin\Resources\TenantResource\Pages\EditTenant;
use App\Models\Booking;
use App\Models\Salon;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingService;
use App\Services\Money;
use App\Services\TenantContext;
use App\Services\TenantProvisioner;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SalonRegionalSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_previews_and_records_only_the_selected_salons_settings(): void
    {
        $baseline = Salon::factory()->create();
        $tenant = app(TenantProvisioner::class)->create('pilot', 'Pilot', 'pilot@example.test');
        $settings = ['slug' => 'pilot', '--locales' => 'hu,uk', '--default-locale' => 'uk', '--currency' => 'UAH'];
        $this->artisan('salon:configure', $settings + ['--dry-run' => true])->expectsOutputToContain('UAH')->assertSuccessful();
        $this->assertDatabaseCount('salon_regional_changes', 0);
        $salon = Salon::withoutGlobalScopes()->where('tenant_id', $tenant->id)->sole();
        $this->assertSame('HUF', $salon->currency);
        $this->artisan('salon:configure', $settings)->assertSuccessful();
        $this->artisan('salon:configure', $settings)->assertSuccessful();
        $this->assertSame('UAH', $salon->refresh()->currency);
        $this->assertSame(['hu', 'uk'], $salon->languages());
        $this->assertSame('uk', $salon->default_locale);
        $this->assertDatabaseHas('salon_regional_changes', ['tenant_id' => $tenant->id, 'source' => 'cli']);
        $this->assertDatabaseCount('salon_regional_changes', 1);
        $this->assertSame('HUF', $baseline->refresh()->currency);
        $this->assertSame(['hu'], $baseline->languages());
        $this->artisan('salon:configure', ['slug' => 'pilot', '--locales' => 'hu,en'])->assertFailed();
        $this->artisan('salon:tenants')->expectsOutputToContain('UAH')->assertSuccessful();
    }

    public function test_owner_can_confirm_existing_prices_and_review_ukrainian_prices_without_conversion(): void
    {
        $salon = Salon::factory()->create();
        $owner = User::factory()->create(['role' => 'owner']);
        $service = Service::factory()->create(['price' => 1200]);
        $this->assertSame('4 900 Ft', Money::format(4900, $salon, 'hu'));
        $this->assertSame('4 900 Ft-tól', Money::price(4900, 'from', $salon));
        $request = ['settings_section' => 'regional', 'enabled_locales' => ['hu', 'uk'], 'default_locale' => 'uk', 'currency' => 'UAH'];
        $this->actingAs($owner)->get(route('admin.settings'))->assertSee('Nyelvek és pénznem');
        $this->post(route('admin.settings.save'), $request)->assertSessionHasErrors('confirm_currency');
        $this->post(route('admin.settings.save'), array_replace($request, ['enabled_locales' => []]))->assertSessionHasErrors('enabled_locales');
        $this->post(route('admin.settings.save'), array_replace($request, ['default_locale' => 'en']))->assertSessionHasErrors('default_locale');
        $this->post(route('admin.settings.save'), $request + ['confirm_currency' => 1])->assertSessionHasNoErrors();
        $this->assertSame(1200, $service->fresh()->price);
        $this->get(route('admin.settings', ['lang' => 'uk']))->assertOk()->assertSee('Мови та валюта')->assertSee('Підтверджую зміну валюти');
        $this->assertDatabaseHas('salon_regional_changes', ['source' => 'owner', 'actor_id' => $owner->id]);
        $this->get(route('admin.services'))->assertSee('1 200 ₴');
        $this->get(route('home'))->assertSee('1 200 ₴');
        $booking = Booking::factory()->create(['service_id' => $service->id, 'price' => 1200]);
        $email = view('emails.booking', ['salon' => $salon->refresh(), 'booking' => $booking, 'kind' => 'confirmed'])->render();
        $this->assertStringContainsString('1 200 ₴', $email);
        $this->assertSame('€45', Money::format(45, new Salon(['currency' => 'EUR']), 'en'));
    }

    public function test_non_huf_currency_blocks_billing_even_with_previously_configured_credentials(): void
    {
        Salon::factory()->create(['currency' => 'EUR', 'features' => ['billing' => true], 'billing_agent_key' => 'dummy', 'billing_vat' => '27', 'billing_approved_at' => now(), 'billing_sending_enabled' => true]);
        $owner = User::factory()->create(['role' => 'owner']);
        $booking = Booking::factory()->create(['status' => 'completed']);
        Http::fake();
        $this->assertFalse(app(BillingService::class)->configured());
        $this->actingAs($owner)->get(route('admin.modules.index'))->assertSee(__('regional.billing'));
        $this->post(route('admin.modules.update'), ['features' => ['billing' => 1]])->assertSessionHasErrors('features.billing');
        $this->post(route('admin.billing.issue', $booking), ['kind' => 'receipt', 'payment_method' => 'készpénz', 'confirm' => 1])->assertNotFound();
        Http::assertNothingSent();
        $this->assertDatabaseCount('fiscal_documents', 0);
    }

    public function test_superadmin_form_creates_then_changes_regional_settings_on_one_customer(): void
    {
        $demo = Salon::factory()->create();
        $admin = User::factory()->create(['role' => 'owner', 'is_super_admin' => true]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('super'));
        Livewire::test(CreateTenant::class)->fillForm(['slug' => 'pilot', 'name' => 'Pilot', 'admin_email' => 'pilot@example.test', 'enabled_locales' => ['hu', 'uk'], 'default_locale' => 'uk', 'currency' => 'UAH'])->call('create')->assertHasNoFormErrors();
        $tenant = Tenant::where('slug', 'pilot')->sole();
        Livewire::test(EditTenant::class, ['record' => $tenant->id])->fillForm(['currency' => 'EUR'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('EUR', app(TenantContext::class)->run($tenant, fn () => Salon::current()->currency));
        $this->assertSame('HUF', $demo->fresh()->currency);
        $this->assertSame(2, DB::table('salon_regional_changes')->where('tenant_id', $tenant->id)->where('actor_id', $admin->id)->where('source', 'superadmin')->count());
    }
}
