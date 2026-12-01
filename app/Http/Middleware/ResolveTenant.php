<?php

namespace App\Http\Middleware;

use App\Models\Salon;
use App\Models\Tenant;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        $host = strtolower($request->getHost());
        $demoHosts = array_filter(array_map(fn ($url): ?string => is_string($url) ? parse_url($url, PHP_URL_HOST) : null, config('salon.demo_urls', [])));
        $tenant = $context->isCentralHost($host) ? Tenant::find(1) : Tenant::where('domain', $host)->first();
        if (! $tenant && in_array($host, array_merge(config('tenancy.demo_domains'), $demoHosts), true)) {
            $tenant = Tenant::find(1);
        }
        $salon = $tenant ? Salon::withoutGlobalScopes()->where('tenant_id', $tenant->id)->first(['name', 'phone', 'email', 'theme', 'demo', 'enabled_locales', 'default_locale']) : null;
        $request->attributes->set('error_contact', ['errorSalonName' => $salon?->name, 'errorPhone' => $salon?->phone, 'errorEmail' => $salon?->email]);
        $enabled = $salon?->languages() ?? ['hu'];
        if ($salon?->demo && $salon->theme === 'salon' && config('salon.demo_hub') && $request->routeIs('home') && $request->query('view') !== 'guest') {
            $enabled = Salon::SupportedLocales;
        }
        $default = in_array($salon?->default_locale, $enabled, true) ? $salon->default_locale : $enabled[0];
        $request->attributes->set('salon_languages', $enabled);
        $request->attributes->set('salon_default_language', $default);
        abort_unless($tenant, 404);
        abort_unless($tenant->status === 'active', 503);
        $originalCookie = config('session.cookie');
        $originalDomain = config('session.domain');
        config(['session.domain' => null, 'session.cookie' => $originalCookie.($tenant->id === 1 ? '' : '_tenant_'.$tenant->id)]);
        $previousLocale = app()->getLocale();
        $browser = array_map(static fn (string $tag): string => strtolower(explode('_', $tag)[0]), $request->getLanguages());
        $candidate = $request->query->has('lang') ? $request->query('lang') : collect($browser)->first(fn (string $language): bool => in_array($language, $enabled, true));
        app()->setLocale(in_array($candidate, $enabled, true) ? $candidate : $default);
        try {
            return $context->run($tenant, fn () => $next($request), $tenant->id === 1 ? $request->root() : $tenant->url());
        } finally {
            app()->setLocale($previousLocale);
            config(['session.cookie' => $originalCookie, 'session.domain' => $originalDomain]);
        }
    }
}
