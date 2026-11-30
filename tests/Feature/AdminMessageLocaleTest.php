<?php

namespace Tests\Feature;

use App\Models\LoyaltyEntry;
use App\Models\Salon;
use App\Models\User;
use App\Services\PublicContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMessageLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_modules_messages_and_validation_follow_the_staff_language(): void
    {
        Salon::factory()->create(['enabled_locales' => ['hu', 'en', 'uk']]);
        $owner = User::factory()->create(['role' => 'owner', 'locale' => 'uk']);
        $this->actingAs($owner)->get(route('admin.modules.index'))->assertOk()->assertSee('Абонементи')->assertSee('Фінанси та заохочення');
        $this->post(route('admin.modules.update'), ['features' => ['waitlist_auto' => 1]])->assertSessionHasErrors(['features.waitlist_auto' => 'Для автоматичних пропозицій увімкніть список очікування та спершу налаштуйте надсилання електронних листів або SMS.']);
        $this->post(route('admin.modules.update'), ['features' => ['passes' => 1]])->assertSessionHas('success', 'Налаштування модулів збережено.');
        $owner->forceFill(['locale' => 'en'])->save();
        $this->get(route('admin.modules.index'))->assertOk()->assertSee('Visit passes')->assertSee('Finances and rewards');
    }

    public function test_settings_field_identifiers_and_stored_loyalty_descriptions_are_stable_across_languages(): void
    {
        $content = app(PublicContent::class);
        $rules = $content->rules();
        $entry = new LoyaltyEntry(['kind' => 'earned', 'description' => 'Elvégzett látogatás: Balayage']);
        app()->setLocale('uk');
        $this->assertArrayHasKey('Меню та нижня частина сторінки', $content->groups());
        $this->assertSame($rules, $content->rules());
        $this->assertSame('Завершений візит: Balayage', $entry->description);
        $this->assertSame('Elvégzett látogatás: Balayage', $entry->getAttributes()['description']);
        $reward = new LoyaltyEntry(['kind' => 'reward', 'description' => 'My custom reward']);
        $this->assertSame('My custom reward', $reward->description);
    }
}
