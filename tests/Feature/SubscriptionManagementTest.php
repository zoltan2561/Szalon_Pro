<?php

namespace Tests\Feature;

use App\Console\Commands\BackupSalon;
use App\Filament\SuperAdmin\Resources\TenantResource;
use App\Filament\SuperAdmin\Resources\TenantResource\Pages\ViewTenant;
use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TrialExpiryReminder;
use App\Services\TenantProvisioner;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriptionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_reminders_are_opt_in_and_sent_once_at_three_one_and_zero_days(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $admin->forceFill(['is_super_admin' => true])->save();
        $tenant = Tenant::factory()->create(['trial_ends_on' => '2026-04-04']);
        $this->travelTo(CarbonImmutable::parse('2026-04-01 08:00', 'Europe/Budapest'));
        $this->artisan('salon:subscription-reminders')->assertSuccessful();
        Notification::assertNothingSent();
        config(['salon.trial_reminders' => true]);
        for ($offset = 0; $offset < 5; $offset++) {
            $this->artisan('salon:subscription-reminders')->assertSuccessful();
            $this->artisan('salon:subscription-reminders')->assertSuccessful();
            $this->travel(1)->days();
        }
        $this->assertSame([3, 1, 0], Notification::sent($admin, TrialExpiryReminder::class)->pluck('days')->all());
        $this->assertSame('active', $tenant->fresh()->status);
    }

    public function test_only_super_admin_edits_and_suspension_uses_existing_host_gate(): void
    {
        Salon::factory()->create();
        $tenant = app(TenantProvisioner::class)->create('local-fixture', 'Stúdió', 'owner@example.test');
        $actor = User::factory()->create();
        $this->actingAs($actor);
        $this->assertFalse(TenantResource::canEdit($tenant));
        $actor->forceFill(['is_super_admin' => true])->save();
        Filament::setCurrentPanel(Filament::getPanel('super'));
        Livewire::test(ViewTenant::class, ['record' => $tenant->id])->callAction('subscription', data: [
            'subscription_plan' => 'standard', 'subscription_status' => 'suspended', 'trial_ends_on' => null, 'next_billing_on' => '2027-01-03', 'billing_note' => 'Local fixture',
        ])->assertHasNoActionErrors();
        $this->assertSame('suspended', $tenant->fresh()->subscription_status);
        $this->get($tenant->url())->assertStatus(503);
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'next_billing_on' => '2027-01-03']);
    }

    public function test_backup_round_trip_includes_billing_fields(): void
    {
        $tenant = Tenant::factory()->create(['subscription_status' => 'past_due', 'next_billing_on' => '2027-01-02', 'billing_note' => 'fixture']);
        $path = storage_path('framework/'.Str::uuid().'.backup');
        try {
            $this->artisan('salon:backup', ['--path' => $path])->assertSuccessful();
            foreach (array_reverse(BackupSalon::CURRENT_TABLES) as $table) {
                DB::table($table)->delete();
            }
            $this->artisan('salon:restore', ['path' => $path])->assertSuccessful();
            $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'subscription_status' => 'past_due', 'next_billing_on' => '2027-01-02', 'billing_note' => 'fixture']);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
