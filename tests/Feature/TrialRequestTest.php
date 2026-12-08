<?php

namespace Tests\Feature;

use App\Filament\SuperAdmin\Resources\TrialRequestResource;
use App\Models\Salon;
use App\Models\Tenant;
use App\Models\TrialRequest;
use App\Models\User;
use App\Notifications\TrialRequestReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TrialRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['salon.demo_hub' => true, 'salon.trial_requests' => true, 'tenancy.central_domains' => ['localhost']]);
        Salon::factory()->create(['demo' => true, 'theme' => 'salon', 'published' => true]);
        Notification::fake();
    }

    private function payload(): array
    {
        return ['name' => 'Teszt Stúdió', 'slug' => 'uj-studio', 'theme' => 'barber', 'email' => 'OWNER@example.test', 'consent' => '1'];
    }

    public function test_trial_is_central_notifies_superadmin_and_releases_closed_requests(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->post('/proba', $this->payload())->assertSessionHasNoErrors()->assertSessionHas('trial_received');
        $trial = TrialRequest::sole();
        $this->assertSame('owner@example.test', $trial->open_email);
        Notification::assertSentTo($admin, TrialRequestReceived::class);
        $this->assertDatabaseCount('tenants', 1);
        $this->post('/proba', $this->payload())->assertSessionHasErrors(['email', 'slug']);
        $this->actingAs($admin);
        $this->get(TrialRequestResource::getUrl('index', panel: 'super'))->assertOk()->assertSee('uj-studio');
        $trial->update(['status' => 'contacted']);
        $this->assertNotNull($trial->open_email);
        $trial->update(['status' => 'rejected']);
        $this->post('/proba', $this->payload())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('trial_requests', 2);
    }

    public function test_rejects_reserved_occupied_invalid_or_nonconsenting_requests(): void
    {
        Tenant::factory()->create(['slug' => 'occupied', 'domain' => 'occupied.localhost']);
        foreach (['admin', 'occupied', 'x.y'] as $slug) {
            $this->post('/proba', array_replace($this->payload(), ['slug' => $slug]))->assertSessionHasErrors('slug');
        }
        $this->post('/proba', array_replace($this->payload(), ['email' => 'bad', 'consent' => '0']))->assertSessionHasErrors(['email', 'consent']);
        $this->assertDatabaseCount('trial_requests', 0);
    }

    public function test_disabled_tenant_and_honeypot_requests_do_not_save(): void
    {
        $this->post('/proba', $this->payload() + ['website' => 'bot'])->assertRedirect();
        Tenant::factory()->create(['slug' => 'other', 'domain' => 'other.localhost']);
        $this->post('http://other.localhost/proba', $this->payload())->assertNotFound();
        config(['salon.trial_requests' => false]);
        $this->post('http://localhost/proba', $this->payload())->assertNotFound();
        $this->assertDatabaseCount('trial_requests', 0);
    }

    public function test_rate_limits_repeated_submissions(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/proba', $this->payload() + ['website' => 'bot'])->assertRedirect();
        }
        $this->post('/proba', $this->payload())->assertTooManyRequests();
    }
}
