<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminAccess;
use App\Http\Middleware\EnsureTenantUser;
use App\Models\Booking;
use App\Models\FiscalDocument;
use App\Models\GiftVoucher;
use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\TenantContext;
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantRoutePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_application_web_route_enforces_the_tenant_session_boundary(): void
    {
        $count = 0;
        foreach (Route::getRoutes() as $route) {
            $action = $route->getAction('uses');
            $appRoute = is_string($action) ? str_starts_with($action, 'App\\Http\\Controllers\\') :
                ($action instanceof \Closure && realpath((new \ReflectionFunction($action))->getFileName()) === realpath(base_path('routes/web.php')));
            if (! $appRoute) {
                continue;
            }
            $middleware = app('router')->gatherRouteMiddleware($route);
            $this->assertContains(EnsureTenantUser::class, $middleware, $route->uri());
            if (str_starts_with($route->uri(), 'admin/')) {
                $this->assertTrue(collect($middleware)->contains(fn ($name) => str_starts_with($name, AdminAccess::class)), $route->uri());
            }
            $count++;
        }
        $this->assertGreaterThan(100, $count);
    }

    public function test_all_application_routes_deny_an_authenticated_foreign_principal_before_dispatch(): void
    {
        Salon::factory()->create();
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = Tenant::factory()->create(['slug' => 'matrix', 'domain' => 'matrix.localhost']);
        app(TenantContext::class)->run($tenant, fn () => Salon::factory()->create());
        foreach (Route::getRoutes() as $route) {
            $action = $route->getAction('uses');
            if (is_string($action) ? ! str_starts_with($action, 'App\\Http\\Controllers\\') : ! ($action instanceof \Closure && realpath((new \ReflectionFunction($action))->getFileName()) === realpath(base_path('routes/web.php')))) {
                continue;
            }
            $params = [];
            foreach ($route->parameterNames() as $key) {
                $pattern = $route->wheres[$key] ?? '';
                $params[$key] = str_contains($pattern, '64') ? str_repeat('a', 64) : (match ($key) {
                    'step' => 'hours','notification' => (string) Str::uuid(),default => 1
                });
            }
            $path = app('url')->toRoute($route, $params, false);
            $url = 'http://matrix.localhost'.$path;
            $this->assertSame($route->getName(), Route::getRoutes()->match(Request::create($url, $route->methods()[0]))->getName());
            $response = $this->actingAs($owner)->call($route->methods()[0], $url);
            $this->assertContains($response->status(), [403, 404], $route->uri());
        }
    }

    public function test_a_local_owner_cannot_read_records_or_redeem_tokens_from_another_fixture(): void
    {
        Salon::factory()->create();
        $sourceOwner = User::factory()->create(['role' => 'owner']);
        $booking = Booking::factory()->create();
        $voucher = GiftVoucher::factory()->create();
        $document = FiscalDocument::factory()->create();
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        WaitlistEntry::factory()->create(['token_hash' => $hash, 'token_expires_at' => now()->addDay()]);
        $notice = (string) Str::uuid();
        DB::table('notifications')->insert(['id' => $notice, 'notifiable_type' => User::class, 'notifiable_id' => $sourceOwner->id, 'type' => 'fixture', 'data' => '{}']);
        DB::table('tenant_impersonations')->insert(['tenant_id' => 1, 'user_id' => $sourceOwner->id, 'actor_id' => $sourceOwner->id, 'token_hash' => $hash, 'expires_at' => now()->addMinute(), 'created_at' => now()]);
        $tenant = Tenant::factory()->create(['slug' => 'matrix', 'domain' => 'matrix.localhost']);
        $owner = app(TenantContext::class)->run($tenant, function () {
            Salon::factory()->create();

            return User::factory()->create(['role' => 'owner']);
        });
        $this->actingAs($owner);
        foreach ([
            ['GET', 'admin.guest', [$booking->guest_id]],
            ['GET', 'admin.booking.photo', [$booking->id, 0]],
            ['GET', 'admin.billing.pdf', [$document->id]],
            ['GET', 'admin.vouchers.qr', [$voucher->id]],
            ['GET', 'booking.manage', [$booking->manage_token]],
            ['GET', 'vouchers.show', [$voucher->public_token]],
            ['GET', 'waitlist.request', [$token]],
            ['GET', 'tenancy.impersonate.consume', [$token]],
            ['POST', 'admin.inbox.open', [$notice]],
        ] as [$method,$name,$params]) {
            $response = $this->call($method, 'http://matrix.localhost'.route($name, $params, false));
            $this->assertContains($response->status(), [403, 404], $name);
        }
        $this->assertDatabaseHas('tenant_impersonations', ['token_hash' => $hash, 'used_at' => null]);
    }

    public function test_confirmation_limit_is_keyed_by_normalized_recipient_across_ips(): void
    {
        $limiter = app(RateLimiter::class)->limiter('booking-submission');
        $keys = [];
        foreach (['127.0.0.1', '127.0.0.2'] as $index => $ip) {
            $request = Request::create('/foglalas', 'POST', ['email' => $index ? 'guest@example.test' : ' Guest@Example.test '], server: ['REMOTE_ADDR' => $ip]);
            $limit = $limiter($request)[2];
            $keys[] = $limit->key;
            $this->assertSame(6, $limit->maxAttempts);
        }
        $this->assertSame($keys[0], $keys[1]);
        $this->assertStringNotContainsString('@', $keys[0]);
    }

    public function test_https_headers_session_and_generic_error_page(): void
    {
        config(['app.debug' => false, 'session.secure' => true]);
        Salon::factory()->create();
        $response = $this->get('https://localhost/belepes');
        $response->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $cookie = collect($response->headers->getCookies())->firstWhere(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertTrue($cookie->isSecure() && $cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->get('/missing-salon-page')->assertNotFound()->assertDontSee(base_path())->assertDontSee('Stack trace');
    }
}
