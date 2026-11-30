<?php

namespace Tests\Feature;

use App\Filament\SuperAdmin\Resources\TenantResource\Pages\ViewTenant;
use App\Mail\OwnerInvitation;
use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OwnerInvitations;
use App\Services\TenantContext;
use App\Services\TenantProvisioner;
use App\Services\TenantReachability;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OwnerInvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://example.test', 'tenancy.base_domain' => 'example.test']);
        $this->partialMock(TenantReachability::class)->shouldReceive('resolveAddresses')->andReturn(['93.184.216.34'])->byDefault();
        Http::preventStrayRequests();
        Mail::fake();
    }

    #[TestWith(['dns', 6, 'DNS'])]
    #[TestWith(['ssl', 60, 'SSL'])]
    #[TestWith(['unavailable', 28, 'nem válaszol'])]
    public function test_connection_failure_blocks_the_invitation(string $status, int $errno, string $label): void
    {
        $tenant = $this->customer();
        Http::fake(['https://judit.example.test/up' => Http::failedConnection("cURL error {$errno}: connection failed")]);

        try {
            app(OwnerInvitations::class)->send($tenant);
            $this->fail('A hibás hostra nem küldhető meghívó.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString($label, $exception->errors()['invitation'][0]);
        }

        $this->assertSame($status, $tenant->fresh()->reachability_status);
        $this->assertNull($tenant->fresh()->invite_sent_at);
        Mail::assertNothingSent();
    }

    public function test_hostinger_placeholder_is_identified_even_when_up_is_missing(): void
    {
        $tenant = $this->customer();
        Http::fake(['https://judit.example.test/up' => Http::response('Not found', 404), 'https://judit.example.test/' => Http::response('<title>Coming soon</title>')]);

        $this->assertSame('placeholder', app(TenantReachability::class)->check($tenant));
        $this->assertSame('Az aldomain még nincs bekötve a SzalonPRO-ba', TenantReachability::label($tenant->fresh()->reachability_status));
        Mail::assertNothingSent();
    }

    public function test_super_admin_checks_the_host_before_the_invitation_action_becomes_available(): void
    {
        $this->signInToCentralAdmin();
        $tenant = $this->customer();
        $this->fakeHealthyHost($tenant);

        Livewire::test(ViewTenant::class, ['record' => $tenant->id])
            ->assertOk()->assertActionDisabled('sendOwnerInvitation')
            ->assertActionDisabled('showOwnerInvitationLink')
            ->callAction('checkReachability')
            ->assertActionEnabled('sendOwnerInvitation')
            ->callAction('sendOwnerInvitation')
            ->assertSee('Elküldve');

        Mail::assertSentCount(1);
        Http::assertSentCount(2);
    }

    #[TestWith(['keep', 'owner@example.test'])]
    #[TestWith(['update', 'forward@example.test'])]
    public function test_admin_sends_to_selected_recipient_and_preserves_or_updates_owner_login(string $choice, string $expectedLogin): void
    {
        $this->signInToCentralAdmin();
        $tenant = $this->customer();
        $this->fakeHealthyHost($tenant);
        $tenant->update(['reachability_status' => 'ready']);
        $owner = OwnerInvitations::ownerQuery($tenant)->sole();
        app(TenantProvisioner::class)->create('masik', 'Másik', 'forward@example.test');

        Livewire::test(ViewTenant::class, ['record' => $tenant->id])
            ->mountAction('sendOwnerInvitation')
            ->assertSchemaStateSet(['recipient' => 'owner@example.test', 'login' => 'keep'])
            ->fillForm(['recipient' => 'forward@example.test', 'login' => $choice])
            ->callMountedAction()->assertHasNoFormErrors()->assertSee('f***@example.test');

        Mail::assertSentCount(1);
        $mail = Mail::sent(OwnerInvitation::class)->sole();
        $this->assertTrue($mail->hasTo('forward@example.test'));
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'email' => $expectedLogin]);
        Auth::logout();
        $this->post($mail->inviteUrl, $this->signup())->assertRedirect('https://judit.example.test/admin/inditas/udvozlet');
        $this->assertAuthenticatedAs($owner);
    }

    public function test_conflicting_login_is_rejected_without_sending_or_assigning_a_token(): void
    {
        $this->signInToCentralAdmin();
        $tenant = $this->customer();
        $this->fakeHealthyHost($tenant);
        $tenant->update(['reachability_status' => 'ready']);
        app(TenantContext::class)->run($tenant, fn () => User::factory()->create(['email' => 'staff@example.test', 'role' => 'staff']));

        Livewire::test(ViewTenant::class, ['record' => $tenant->id])
            ->callAction('sendOwnerInvitation', ['recipient' => 'Staff@example.test', 'login' => 'update'])
            ->assertHasFormErrors(['recipient']);

        Mail::assertNothingSent();
        $this->assertNull($tenant->fresh()->invite_token_hash);
        $this->assertSame('owner@example.test', OwnerInvitations::ownerQuery($tenant)->value('email'));
    }

    public function test_link_modal_rotates_without_mail_and_preserves_last_delivery_and_its_own_seven_day_lifetime(): void
    {
        $actor = $this->signInToCentralAdmin();
        $tenant = $this->customer();
        $this->fakeHealthyHost($tenant);
        app(OwnerInvitations::class)->send($tenant, 'forward@example.test');
        $lastSent = $tenant->fresh()->invite_sent_at;
        $this->travel(6)->days();
        $this->freezeSecond();
        Log::spy();

        $page = Livewire::test(ViewTenant::class, ['record' => $tenant->id])
            ->mountAction('showOwnerInvitationLink')->callMountedAction();
        $link = $page->get('mountedActions.0.data.invite_url');
        $this->assertIsString($link);
        $page->call('unmountAction')->assertDontSee($link);
        Log::shouldHaveReceived('info')->with('Tulajdonosi meghívó link megjelenítve.', ['tenant_id' => $tenant->id, 'actor_id' => $actor->id, 'requested_at' => now()->toIso8601String()])->once();
        Mail::assertSentCount(1);
        $this->assertSame($lastSent, $tenant->fresh()->invite_sent_at);
        $this->assertSame('f***@example.test', $tenant->fresh()->invite_recipient_masked);
        Auth::logout();
        $this->get(Mail::sent(OwnerInvitation::class)->sole()->inviteUrl)->assertGone();
        $this->travel(2)->days();
        $this->get($link)->assertOk();
        $this->travel(5)->days();
        $this->get($link)->assertGone();
    }

    public function test_ordinary_owner_cannot_access_invitation_actions(): void
    {
        $this->signInToCentralAdmin(false);
        $tenant = $this->customer();
        $tenant->update(['reachability_status' => 'ready']);

        Livewire::test(ViewTenant::class, ['record' => $tenant->id])->assertForbidden();

        $this->assertNull($tenant->fresh()->invite_token_hash);
        Mail::assertNothingSent();
    }

    public function test_first_link_can_be_accepted_once_without_delivery_history_or_mail_configuration(): void
    {
        $actor = $this->signInToCentralAdmin();
        $tenant = $this->customer();
        $this->fakeHealthyHost($tenant);
        config(['mail.default' => 'log']);

        $link = app(OwnerInvitations::class)->generateLink($tenant, $actor);

        $this->assertNull(OwnerInvitations::lastDelivery($tenant->fresh()));
        $this->assertSame('Link létrehozva', OwnerInvitations::label($tenant->fresh()));
        Mail::assertNothingSent();
        Auth::logout();
        $this->post($link, $this->signup())->assertRedirect('https://judit.example.test/admin/inditas/udvozlet');
        $this->post($link, $this->signup())->assertGone();
    }

    public function test_link_issued_before_delivery_tracking_still_expires_seven_days_after_sending(): void
    {
        $tenant = $this->customer();
        $this->fakeHealthyHost($tenant);
        app(OwnerInvitations::class)->send($tenant);
        $link = Mail::sent(OwnerInvitation::class)->sole()->inviteUrl;
        $tenant->refresh()->update(['invite_issued_at' => null, 'invite_recipient_masked' => null]);

        $this->get($link)->assertOk();
        $this->travel(7)->days();
        $this->get($link)->assertGone();
    }

    public function test_foreign_redirect_or_unrelated_success_is_not_a_working_application(): void
    {
        $tenant = $this->customer();
        Http::fake(['https://judit.example.test/up' => Http::response('welcome'), 'https://judit.example.test/' => Http::response('', 302, ['Location' => 'https://elsewhere.example'])]);

        $this->assertSame('unavailable', app(TenantReachability::class)->check($tenant));
        Http::assertSentCount(2);
    }

    public function test_invite_uses_the_customer_https_host_in_html_and_plain_text_and_logs_in_once(): void
    {
        $tenant = $this->customer();
        $owner = User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->sole();
        $this->assertSame('Tulajdonos', $owner->name);
        $this->get('https://'.$tenant->domain.'/up')->assertOk()->assertHeader('X-SzalonPRO-Host', $tenant->domain);
        $this->fakeHealthyHost($tenant);

        app(OwnerInvitations::class)->send($tenant);

        Mail::assertSentCount(1);
        $mail = Mail::sent(OwnerInvitation::class)->sole();
        $this->assertTrue($mail->hasTo('owner@example.test'));
        $this->assertStringStartsWith('https://judit.example.test/meghivo/', $mail->inviteUrl);
        $mail->assertSeeInHtml($mail->inviteUrl)->assertSeeInText($mail->inviteUrl);
        $mail->assertSeeInHtml('magyar idő')->assertSeeInText('magyar idő');
        $this->get($mail->inviteUrl)->assertOk()->assertSee('Üdvözlünk a SzalonPRO-ban')->assertSee('Tulajdonos');
        $this->post($mail->inviteUrl, $this->signup())->assertRedirect('https://judit.example.test/admin/inditas/udvozlet');
        $this->assertAuthenticatedAs($owner);
        $this->get('https://judit.example.test/admin/inditas/udvozlet')->assertOk()->assertSee(__('launch.welcome', ['name' => 'Judit']));
        $this->get('https://judit.example.test/admin')->assertOk()->assertDontSee(__('launch.welcome', ['name' => 'Judit']));
        $updated = $owner->withoutGlobalScopes()->findOrFail($owner->id);
        $this->assertSame('Judit', $updated->name);
        $this->assertTrue(Hash::check($this->signup()['password'], $updated->password));
        $this->assertSame('Elfogadva', OwnerInvitations::label($tenant->fresh()));
        $this->post($mail->inviteUrl, $this->signup())->assertGone();
    }

    public function test_only_the_most_recent_invite_can_be_used_and_only_on_the_selected_host(): void
    {
        $tenant = $this->customer();
        app(TenantProvisioner::class)->create('masik', 'Másik', 'owner@example.test');
        $this->fakeHealthyHost($tenant);
        $invites = app(OwnerInvitations::class);
        $invites->send($tenant);
        $invites->send($tenant);
        $mails = Mail::sent(OwnerInvitation::class);
        Mail::assertSentCount(2);

        $this->post($mails->first()->inviteUrl, $this->signup())->assertGone();
        $current = $mails->last()->inviteUrl;
        $this->post(str_replace('judit.example.test', 'masik.example.test', $current), $this->signup())->assertGone();
        $this->assertGuest();
        $this->get($current)->assertOk();
        $this->travel(7)->days();
        $this->post($current, $this->signup())->assertGone();
        $this->assertNull($tenant->fresh()->invite_accepted_at);
    }

    public function test_private_dns_answers_block_the_http_probe(): void
    {
        $tenant = $this->customer();
        $this->partialMock(TenantReachability::class)->shouldReceive('resolveAddresses')->with($tenant->domain)->andReturn(['::1']);

        $this->assertSame('dns', app(TenantReachability::class)->check($tenant));
        Http::assertNothingSent();
    }

    public function test_unsafe_or_suspended_hosts_are_never_contacted(): void
    {
        $tenant = $this->customer();
        $tenant->update(['domain' => 'foreign.example.test']);
        $this->assertFalse(TenantReachability::canCheck($tenant));
        $tenant->update(['domain' => 'judit.example.test', 'status' => 'suspended']);
        $this->assertFalse(TenantReachability::canCheck($tenant));
        $this->assertFalse(TenantReachability::canCheck(Tenant::findOrFail(1)));
        Http::assertNothingSent();
    }

    private function customer(): Tenant
    {
        return app(TenantProvisioner::class)->create('judit', 'Judit Stúdió', 'owner@example.test');
    }

    private function signInToCentralAdmin(bool $super = true): User
    {
        config(['tenancy.central_domains' => ['localhost', '127.0.0.1', 'example.test']]);
        Salon::factory()->create();
        $actor = User::factory()->create(['role' => 'owner']);
        $actor->forceFill(['is_super_admin' => $super])->save();
        $this->actingAs($actor);
        Filament::setCurrentPanel(Filament::getPanel('super'));

        return $actor;
    }

    private function fakeHealthyHost(Tenant $tenant): void
    {
        Http::fake(['https://'.$tenant->domain.'/up' => Http::response('Application up', 200, ['X-SzalonPRO-Host' => $tenant->domain])]);
    }

    /** @return array{name: string, password: string, password_confirmation: string} */
    private function signup(): array
    {
        return ['name' => 'Judit', 'password' => 'first-owner-passphrase', 'password_confirmation' => 'first-owner-passphrase'];
    }
}
