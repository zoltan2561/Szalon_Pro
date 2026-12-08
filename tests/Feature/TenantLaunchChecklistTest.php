<?php

namespace Tests\Feature;

use App\Filament\SuperAdmin\Resources\TenantResource\Pages\ViewTenant;
use App\Models\Salon;
use App\Models\Service;
use App\Models\User;
use App\Services\SubdomainLinker;
use App\Services\TenantContext;
use App\Services\TenantHostProbe;
use App\Services\TenantLaunchChecklist;
use App\Services\TenantProvisioner;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class TenantLaunchChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewing_an_unprepared_tenant_only_reads_and_the_template_is_scoped(): void
    {
        config(['tenancy.central_domains' => ['localhost']]);
        Salon::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('super'));
        $tenant = app(TenantProvisioner::class)->create('local-fixture', 'Stúdió', 'owner@example.test', theme: 'nails');
        $this->mock(TenantHostProbe::class)->shouldReceive('check')->never();
        Http::preventStrayRequests();
        Mail::fake();
        DB::enableQueryLog();
        $component = Livewire::test(ViewTenant::class, ['record' => $tenant->id])->assertOk()->assertSee('Indítási ellenőrzőlista')->assertSee('Hamarosan nyitunk');
        $this->assertEmpty(collect(DB::getQueryLog())->filter(fn (array $entry): bool => (bool) preg_match('/^\s*(insert|update|delete|replace)\b/i', $entry['query'])));
        $steps = app(TenantLaunchChecklist::class)->steps($tenant);
        $this->assertCount(6, $steps);
        $this->assertSame([], array_filter(array_column($steps, 'ready')));
        $component->callAction('applyServiceTemplate');
        $this->assertDatabaseCount('services', 4);
        $this->assertSame(4, Service::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count());
        $this->mock(SubdomainLinker::class)->shouldReceive('isLinked')->andReturn(true);
        $tenant->update(['reachability_status' => 'ready', 'reachability_checked_at' => now(), 'invite_accepted_at' => now()]);
        app(TenantContext::class)->run($tenant, fn () => Salon::current()->update(['published' => true, 'opening_hours' => [1 => [['09:00', '16:00']]]]));
        $steps = app(TenantLaunchChecklist::class)->steps($tenant);
        foreach (['domain', 'https', 'invitation', 'services', 'hours'] as $key) {
            $this->assertTrue($steps[$key]['ready'], $key);
        }
        $this->assertFalse($steps['publication']['ready']);
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }
}
