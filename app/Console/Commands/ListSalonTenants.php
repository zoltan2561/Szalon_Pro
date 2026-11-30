<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\Tenant;
use App\Services\TenantReachability;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

#[Signature('salon:tenants {--smoke : Minden aktív szalon és konfigurált demó HTTP-ellenőrzése}
    {--allow-qa-dns-failure : Az ismert qa-tenant-20261102.szalon.pro DNS-hibája csak figyelmeztetés}')]
#[Description('Tenantok, aldomain-bekötések és utolsó foglalások áttekintése')]
class ListSalonTenants extends Command
{
    public function handle(): int
    {
        $latest = Booking::withoutGlobalScopes()->selectRaw('tenant_id, MAX(created_at) AS last_booking')->groupBy('tenant_id')->pluck('last_booking', 'tenant_id');
        $salons = Salon::withoutGlobalScopes()->get()->keyBy('tenant_id');
        $rows = [];
        $origins = [rtrim(config('app.url'), '/')];
        foreach (Tenant::orderBy('id')->get() as $tenant) {
            $salon = $salons->get($tenant->id);
            $rows[] = [$tenant->domain, $tenant->status, implode(', ', $salon?->languages() ?? ['hu']), $salon?->currency ?? 'HUF', $this->linkStatus($tenant), $latest->get($tenant->id) ?? '—'];
            if ($tenant->status === 'active') {
                $origins[] = $tenant->url();
            }
        }
        $this->table(['Host', 'Állapot', 'Nyelvek', 'Pénznem', 'Bekötés', 'Utolsó foglalás létrehozva (UTC)'], $rows);
        if (! $this->option('smoke')) {
            return self::SUCCESS;
        }
        $port = parse_url(config('app.url'), PHP_URL_PORT);
        foreach (config('tenancy.demo_domains') as $host) {
            $origins[] = parse_url(config('app.url'), PHP_URL_SCHEME).'://'.$host.($port ? ':'.$port : '');
        }
        foreach (array_filter(config('salon.demo_urls')) as $url) {
            $origins[] = rtrim(explode('?', $url, 2)[0], '/');
        }
        $failed = false;
        foreach (array_unique($origins) as $origin) {
            $host = parse_url($origin, PHP_URL_HOST);
            if (! $host || ! in_array(parse_url($origin, PHP_URL_SCHEME), ['http', 'https'], true) || parse_url($origin, PHP_URL_USER) !== null || parse_url($origin, PHP_URL_QUERY) !== null || parse_url($origin, PHP_URL_FRAGMENT) !== null || parse_url($origin, PHP_URL_PATH)) {
                $this->error('Érvénytelen host a kiadási ellenőrzésben.');
                $failed = true;

                continue;
            }
            foreach (['/up', '/'] as $path) {
                $url = $origin.$path;
                try {
                    $response = Http::withoutRedirecting()->timeout(10)->connectTimeout(4)->get($url);
                    if ($response->ok() && $response->body() !== '' && ! TenantReachability::isPlaceholder($response)
                        && ($path !== '/up' || $response->header('X-SzalonPRO-Host') === $host)) {
                        $this->info('OK '.$url);

                        continue;
                    }
                    $this->error('HIBA '.$url.' (HTTP '.$response->status().', ellenőrizd a bekötést)');
                } catch (ConnectionException $exception) {
                    $cause = $exception->getPrevious();
                    if ($this->option('allow-qa-dns-failure') && $host === 'qa-tenant-20261102.szalon.pro'
                        && $cause instanceof ConnectException && str_starts_with($cause->getMessage(), 'cURL error 6:')) {
                        $this->warn('FIGYELEM '.$url.' (ismert QA DNS-hiba, cURL 6)');

                        continue;
                    }
                    $this->error('HIBA '.$url.' (kapcsolati vagy TLS-hiba)');
                }
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function linkStatus(Tenant $tenant): string
    {
        if ((int) $tenant->id === 1) {
            return 'központi';
        }
        $root = config('salon.subdomain_root');
        if (! $root || ! realpath($root) || ! preg_match('/^[a-z0-9-]+$/D', $tenant->slug)) {
            return 'ismeretlen';
        }
        $path = $root.DIRECTORY_SEPARATOR.$tenant->slug;
        if (is_link($path)) {
            return realpath($path) === realpath($root) ? 'közös gyökér' : 'eltérő cél';
        }

        return file_exists($path) ? 'külön útvonal' : 'hiányzik';
    }
}
