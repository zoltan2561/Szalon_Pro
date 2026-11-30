<?php

namespace Tests\Feature;

use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupportSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_support_session_names_the_salon_and_records_its_end(): void
    {
        Salon::factory()->create();
        $admin = User::factory()->create(['role' => 'owner']);
        $admin->forceFill(['is_super_admin' => true])->save();
        $tenant = app(TenantProvisioner::class)->create('pilot', 'Pilot Szalon', 'pilot@example.test');
        $this->actingAs($admin)->post(route('tenancy.impersonate.start', Tenant::findOrFail(1)))->assertForbidden();
        $response = $this->post(route('tenancy.impersonate.start', $tenant))->assertRedirect();
        auth()->forgetGuards();
        $this->get($response->headers->get('Location'))->assertRedirect();
        $this->get($tenant->url().'/admin')->assertOk()->assertSee('Főadminként vagy itt: Pilot Szalon')->assertSee('Vissza a főadminba');
        $this->post($tenant->url().'/foadmin/visszateres')->assertRedirect();
        $this->assertNotNull(DB::table('tenant_impersonations')->where('actor_id', $admin->id)->where('tenant_id', $tenant->id)->value('ended_at'));
    }
}
