<?php

namespace Tests\Feature;

use App\Models\Tenant;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TenantInventoryTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, int, bool, int}> */
    public static function connectionFailures(): array
    {
        return [
            'explicit QA DNS exception' => ['qa-tenant-20261102.szalon.pro', 6, true, 0],
            'strict default' => ['qa-tenant-20261102.szalon.pro', 6, false, 1],
            'QA TLS error' => ['qa-tenant-20261102.szalon.pro', 60, true, 1],
            'customer DNS error' => ['pilot.szalon.pro', 6, true, 1],
        ];
    }

    #[DataProvider('connectionFailures')]
    public function test_smoke_only_tolerates_the_explicit_qa_dns_exception(string $domain, int $errno, bool $allow, int $exitCode): void
    {
        $tenant = Tenant::factory()->create(['domain' => $domain]);
        Http::fake(function (Request $request) use ($domain, $errno) {
            $host = parse_url($request->url(), PHP_URL_HOST);
            if ($host === $domain) {
                throw new ConnectException("cURL error {$errno}: Connection failure", new PsrRequest('GET', $request->url()));
            }

            return Http::response('Online', 200, ['X-SzalonPRO-Host' => $host]);
        });

        $this->artisan('salon:tenants', ['--smoke' => true, '--allow-qa-dns-failure' => $allow])
            ->expectsOutputToContain(($exitCode === 0 ? 'FIGYELEM ' : 'HIBA ').$tenant->url().'/up')
            ->assertExitCode($exitCode);
    }

    public function test_list_includes_suspended_tenants_without_contacting_hosts(): void
    {
        Http::preventStrayRequests();
        $tenant = Tenant::factory()->create(['status' => 'suspended']);

        $this->artisan('salon:tenants')->expectsOutputToContain($tenant->domain)->assertSuccessful();
    }

    public function test_smoke_checks_every_active_host_and_demo_even_when_one_is_down(): void
    {
        $offline = Tenant::factory()->create(['domain' => 'offline.test']);
        $suspended = Tenant::factory()->create(['domain' => 'paused.test', 'status' => 'suspended']);
        config(['salon.demo_urls' => ['barber' => 'https://barber.test'], 'tenancy.demo_domains' => ['alias.test']]);
        $urls = [];
        Http::fake(function (Request $request) use (&$urls, $offline) {
            $urls[] = $request->url();
            $host = parse_url($request->url(), PHP_URL_HOST);
            if ($host === $offline->domain) {
                return Http::response('Leállítva', 503);
            }
            if ($host === 'barber.test') {
                return Http::response('<title>Coming soon</title>');
            }

            return Http::response('Application up', 200, ['X-SzalonPRO-Host' => $host]);
        });

        $this->artisan('salon:tenants --smoke')->expectsOutputToContain('HIBA '.$offline->url().'/up')
            ->expectsOutputToContain('HIBA https://barber.test/')->assertFailed();
        $this->assertContains($offline->url().'/', $urls);
        $this->assertNotContains($suspended->url().'/up', $urls);
        $this->assertContains(str_replace(parse_url(config('app.url'), PHP_URL_HOST), 'alias.test', config('app.url')).'/up', $urls);
    }

    public function test_healthy_host_returns_success_and_an_unrelated_health_page_fails(): void
    {
        config(['salon.demo_urls' => ['salon' => 'https://demo.test:8443/?view=salon']]);
        $valid = true;
        Http::fake(function (Request $request) use (&$valid) {
            return Http::response('Online', 200, $valid ? ['X-SzalonPRO-Host' => parse_url($request->url(), PHP_URL_HOST)] : []);
        });

        $this->artisan('salon:tenants --smoke')->assertSuccessful();
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://demo.test:8443/up');
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://demo.test:8443/');
        $valid = false;
        $this->artisan('salon:tenants --smoke')->assertFailed();
    }
}
