<?php

namespace Tests\Feature;

use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SalonLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_selection_is_scoped_to_the_host_and_uses_enabled_languages_only(): void
    {
        $salon = Salon::factory()->create(['published' => false, 'enabled_locales' => ['uk', 'en'], 'default_locale' => 'uk']);
        $browser = ['Accept-Language' => 'fr-FR, en-GB;q=0.9, uk;q=0.7'];
        $this->get('/missing-page?lang=uk', $browser)->assertNotFound()->assertSee('Сторінку не знайдено');
        $this->get('/', $browser)->assertOk()->assertSee('<html lang="en"', false)->assertSee('Opening soon');
        $this->get('/?lang=uk', $browser)->assertSee('Незабаром відкриття')->assertSee('Українська');
        $this->get('/', $browser)->assertSee('<html lang="uk"', false);
        $tenant = Tenant::factory()->create(['domain' => 'second.example.test']);
        app(TenantContext::class)->run($tenant, fn () => Salon::factory()->create(['enabled_locales' => ['uk', 'en'], 'default_locale' => 'en']));
        $this->get('http://second.example.test/', $browser)->assertSee('<html lang="en"', false);
        $this->get('/?lang=hu', $browser)->assertSee('<html lang="uk"', false);
        $salon->update(['enabled_locales' => null, 'default_locale' => 'hu']);
        $this->get('/?lang=uk', $browser)->assertSee('<html lang="hu"', false)->assertDontSee('salon-language-menu');
    }

    public function test_footer_displays_the_custom_tagline_only_in_the_salon_language(): void
    {
        Salon::factory()->create(['enabled_locales' => ['hu', 'uk'], 'default_locale' => 'hu', 'content' => ['footer_tagline' => 'Kézzel írt lábléc.']]);

        $this->get('/adatkezeles?lang=hu')->assertOk()->assertSee('Kézzel írt lábléc.');
        $this->get('/adatkezeles?lang=uk')->assertOk()->assertSee('<html lang="uk"', false)->assertDontSee('Kézzel írt lábléc.');
    }

    public function test_team_member_can_save_their_own_language_and_cannot_choose_a_disabled_language(): void
    {
        Salon::factory()->create(['enabled_locales' => ['hu', 'uk']]);
        $user = User::factory()->create(['role' => 'owner']);
        $this->actingAs($user)->post(route('admin.account.locale'), ['locale' => 'en'])->assertSessionHasErrors('locale');
        $this->post(route('admin.account.locale'), ['locale' => 'uk'])->assertRedirect(route('admin.today'));
        $this->assertSame('uk', $user->fresh()->locale);
        $this->get('/admin')->assertOk()->assertSee('<html lang="uk"', false);
    }

    public function test_translation_files_contain_valid_utf8_without_encoding_artifacts(): void
    {
        foreach (File::allFiles(lang_path()) as $file) {
            $contents = $file->getContents();
            $this->assertTrue(mb_check_encoding($contents, 'UTF-8'), $file->getRelativePathname());
            $this->assertDoesNotMatchRegularExpression('/[ÂĂÃ]/u', $contents, $file->getRelativePathname());
        }
    }

    public function test_all_hungarian_translation_keys_are_available_in_english_and_ukrainian(): void
    {
        foreach (glob(lang_path('hu/*.php')) as $path) {
            $expected = array_keys(Arr::dot(require $path));
            foreach (['en', 'uk'] as $locale) {
                $file = lang_path($locale.'/'.basename($path));
                $this->assertFileExists($file);
                $this->assertSame([], array_values(array_diff($expected, array_keys(Arr::dot(require $file)))), $file);
            }
        }
    }
}
