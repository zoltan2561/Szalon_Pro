<?php

namespace Tests\Feature;

use App\Models\Salon;
use App\Models\Service;
use App\Models\Staff;
use App\Models\User;
use App\Services\SalonSetup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class OwnerLaunchTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_publish_from_empty_salon_with_editable_templates_and_optional_branding(): void
    {
        $salon = Salon::factory()->create(['demo' => false, 'published' => false, 'address' => '', 'email' => '', 'phone' => '', 'opening_hours' => [], 'terms' => null, 'privacy' => null]);
        $this->actingAs(User::factory()->create(['role' => 'owner']));
        $this->get('/admin/inditas')->assertOk()->assertSee('0 / 6 kész')->assertSee('<button class="button" disabled', false);
        $this->post('/admin/inditas/kozzetetel', ['content_rights' => 1])->assertSessionHasErrors('published');
        foreach (SalonSetup::Steps as $step) {
            $this->get('/admin/inditas')->assertSee(route('admin.launch.edit', $step).'#launch-'.$step, false);
            $this->get('/admin/inditas/lepes/'.$step)->assertOk()->assertSee('id="launch-'.$step.'"', false)->assertSee('Vissza az útmutatóhoz');
        }
        $this->post('/admin/inditas/lepes/business', ['name' => 'Studio', 'address' => 'Park 12.', 'email' => 'studio@example.test', 'phone' => '+36301234567'])->assertSessionHasNoErrors();
        $this->post('/admin/inditas/lepes/hours', ['days' => [1, 2, 3], 'start' => '09:00', 'end' => '17:00'])->assertSessionHasNoErrors();
        $this->post('/admin/inditas/lepes/services', ['theme' => 'nails'])->assertSessionHasNoErrors();
        $this->post('/admin/inditas/lepes/services', ['theme' => 'nails'])->assertSessionHasNoErrors();
        $this->assertSame(4, Service::count());
        $this->get('/admin/inditas')->assertSee('3 / 6 kész');
        $this->post('/admin/inditas/lepes/staff', ['name' => 'Judit'])->assertSessionHasNoErrors();
        $this->assertSame(4, Staff::sole()->services()->count());
        $this->post('/admin/inditas/lepes/policy', ['terms' => 'My terms', 'privacy' => 'My privacy notice'])->assertSessionHasNoErrors();
        $this->get('/admin/inditas')->assertSee('5 / 6 kész')->assertDontSee('<button class="button" disabled', false);
        $this->post('/admin/inditas/kozzetetel')->assertSessionHasErrors('content_rights');
        $this->post('/admin/inditas/kozzetetel', ['content_rights' => '1'])->assertRedirectToRoute('admin.launch');
        $this->assertTrue($salon->fresh()->published);
        $this->get('/admin/inditas')->assertSee('Kész, élsz!')->assertSee(route('admin.launch.qr'));
        $this->get('/admin/inditas/qr')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->get('/admin')->assertDontSee(__('launch.resume'))->assertDontSee('class="launch-badge"', false);
    }

    public function test_staff_and_demo_owners_cannot_use_the_guide(): void
    {
        $salon = Salon::factory()->create(['demo' => false]);
        $staff = Staff::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'staff', 'staff_id' => $staff->id]));
        $this->get('/admin')->assertOk()->assertDontSee(__('launch.help'));
        $this->post('/admin/inditas/lepes/brand', ['later' => 1])->assertForbidden();
        $this->get('/admin/inditas')->assertForbidden();
        $salon->update(['demo' => true]);
        $this->actingAs(User::factory()->create(['role' => 'owner']));
        $this->get('/admin')->assertDontSee(__('launch.help'));
        $this->get('/admin/inditas')->assertNotFound();
        $this->post('/admin/inditas/lepes/brand', ['later' => 1])->assertNotFound();
    }

    public function test_every_guide_key_exists_in_each_supported_language(): void
    {
        foreach (array_keys(__('launch', [], 'hu')) as $key) {
            foreach (Salon::SupportedLocales as $locale) {
                $this->assertTrue(Lang::hasForLocale('launch.'.$key, $locale));
            }
        }
    }
}
