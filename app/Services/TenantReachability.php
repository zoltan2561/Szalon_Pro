<?php

namespace App\Services;

use App\Models\Salon;
use App\Models\Tenant;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class TenantReachability implements TenantHostProbe
{
    public static function label(?string $status): string
    {
        return match ($status) {
            'ready' => 'Elérhető',
            'dns' => 'Hiányzó DNS-rekord',
            'ssl' => 'SSL-hiba',
            'placeholder' => 'Az aldomain még nincs bekötve a SzalonPRO-ba',
            'unavailable' => 'Az alkalmazás nem válaszol',
            default => 'Még nincs ellenőrizve',
        };
    }

    public static function guidance(string $status): string
    {
        return match ($status) {
            'ready' => 'A szalon saját címe HTTPS-kapcsolaton elérhető.',
            'dns' => 'Vedd fel az aldomaint a Hostinger hPanelben, és ellenőrizd a DNS-rekordját.',
            'ssl' => 'Aktiváld az aldomain SSL-tanúsítványát a Hostinger hPanelben.',
            'placeholder' => 'A tárhely alapoldala látszik. Kösd be az aldomaint a közös SzalonPRO alkalmazásba.',
            default => 'Ellenőrizd az aldomain dokumentumgyökerét és az alkalmazás /up oldalát.',
        };
    }

    public static function canCheck(Tenant $tenant): bool
    {
        return $tenant->exists && (int) $tenant->id !== 1 && $tenant->status === 'active'
            && preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $tenant->slug) === 1
            && $tenant->domain === $tenant->slug.'.'.config('tenancy.base_domain')
            && Salon::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('demo', false)->exists();
    }

    public function check(Tenant $tenant): string
    {
        abort_unless(self::canCheck($tenant), 403);
        $status = $this->probe($tenant->domain);
        $tenant->update(['reachability_status' => $status, 'reachability_checked_at' => now()]);

        return $status;
    }

    /** @return list<string> */
    public function resolveAddresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return array_values(array_filter(array_map(static fn (array $record): ?string => $record['ip'] ?? $record['ipv6'] ?? null, $records)));
    }

    private function probe(string $host): string
    {
        $addresses = $this->resolveAddresses($host);
        if ($addresses === [] || array_filter($addresses, static fn (string $address): bool => ! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE))) {
            return 'dns';
        }
        if (! defined('CURLOPT_RESOLVE')) {
            return 'unavailable';
        }
        $pinned = array_map(static fn (string $address): string => str_contains($address, ':') ? '['.$address.']' : $address, $addresses);
        $origin = 'https://'.$host;
        $client = Http::withoutRedirecting()->connectTimeout(3)->timeout(5)->withOptions([
            'verify' => true,
            'proxy' => '',
            'curl' => [CURLOPT_RESOLVE => [$host.':443:'.implode(',', $pinned)]],
        ]);
        try {
            $health = $client->get($origin.'/up');
            if ($health->ok() && $health->header('X-SzalonPRO-Host') === $host && ! self::isPlaceholder($health)) {
                $status = 'ready';
            } else {
                $status = self::isPlaceholder($health) || self::isPlaceholder($client->get($origin.'/'))
                    ? 'placeholder' : 'unavailable';
            }
        } catch (ConnectionException $exception) {
            $cause = $exception->getPrevious();
            $errno = $cause && method_exists($cause, 'getHandlerContext') ? ($cause->getHandlerContext()['errno'] ?? null) : null;
            if ($errno === null && preg_match('/cURL error (\d+):/', $exception->getMessage(), $match)) {
                $errno = (int) $match[1];
            }
            $status = match ($errno) {
                6 => 'dns',
                35, 51, 58, 59, 60, 77, 83, 90, 91 => 'ssl',
                default => 'unavailable',
            };
        }

        return $status;
    }

    public static function isPlaceholder(Response $response): bool
    {
        return str_ends_with(strtolower((string) parse_url($response->header('Location'), PHP_URL_PATH)), '/default.php')
            || preg_match('~<title[^>]*>\s*(?:coming soon|default page|hostinger[^<]*)\s*</title>|\bcoming soon\b|hostinger[^<]*(?:default|parked)~i', $response->body()) === 1;
    }
}
