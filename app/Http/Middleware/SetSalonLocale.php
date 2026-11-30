<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetSalonLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $enabled = $request->attributes->get('salon_languages', ['hu']);
        $default = $request->attributes->get('salon_default_language', 'hu');
        $sessionKey = 'salon_language_'.hash('sha256', strtolower($request->getHost()));
        if ($request->query->has('lang')) {
            $language = $request->query('lang');
            $locale = in_array($language, $enabled, true) ? $language : $default;
            $request->session()->put($sessionKey, $locale);
        } else {
            $preferred = $request->is('admin', 'admin/*', 'szalon-admin*') ? $request->user()?->locale : null;
            $locale = collect([$preferred, $request->session()->get($sessionKey), app()->getLocale()])
                ->first(fn ($candidate): bool => in_array($candidate, $enabled, true)) ?? $default;
        }
        $previous = app()->getLocale();
        app()->setLocale($request->is('foadmin', 'foadmin/*') ? 'hu' : $locale);
        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
