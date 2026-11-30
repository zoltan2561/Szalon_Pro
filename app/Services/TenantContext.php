<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

class TenantContext
{
    private ?Tenant $current = null;

    public function id(): int
    {
        return (int) ($this->current?->getKey() ?? 1);
    }

    public function tenant(): ?Tenant
    {
        return $this->current;
    }

    public function isCentralHost(?string $host = null): bool
    {
        return in_array(strtolower($host ?? request()->getHost()), config('tenancy.central_domains'), true);
    }

    public function run(Tenant $tenant, callable $callback, ?string $rootUrl = null): mixed
    {
        $previous = $this->current;
        $previousRoot = URL::to('/');
        $cachedSalon = request()->attributes->get('current_salon');
        $this->current = $tenant;
        request()->attributes->remove('current_salon');
        tenancy()->initialize($tenant);
        URL::forceRootUrl($rootUrl ?? $tenant->url());
        try {
            return $callback();
        } finally {
            $this->current = $previous;
            request()->attributes->remove('current_salon');
            if ($cachedSalon) {
                request()->attributes->set('current_salon', $cachedSalon);
            }
            if ($previous) {
                tenancy()->initialize($previous);
            } else {
                tenancy()->end();
            }
            URL::forceRootUrl($previousRoot);
        }
    }

    public function each(callable $callback): void
    {
        Tenant::where('status', 'active')->orderBy('id')->each(fn (Tenant $tenant) => $this->run($tenant, $callback));
    }

    public function eachSafely(string $operation, callable $callback): int
    {
        $failures = 0;
        Tenant::where('status', 'active')->orderBy('id')->each(function (Tenant $tenant) use ($operation, $callback, &$failures): void {
            try {
                $this->run($tenant, $callback);
            } catch (Throwable $exception) {
                $failures++;
                Log::error('Tenant scheduled work failed.', ['operation' => $operation, 'tenant_id' => $tenant->id, 'exception' => $exception]);
            }
        });

        return $failures;
    }
}
