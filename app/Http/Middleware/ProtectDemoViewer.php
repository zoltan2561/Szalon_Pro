<?php

namespace App\Http\Middleware;

use App\Services\DemoAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ProtectDemoViewer
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isDemoViewer()) {
            return $next($request);
        }
        if ($request->isMethod('POST') && $request->routeIs('logout')) {
            return $next($request);
        }
        $access = app(DemoAccess::class);
        if ($access->viewer()?->id !== $request->user()->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(404);
        }
        if ($request->isMethodSafe() && $request->routeIs('login')) {
            return redirect()->route('admin.today');
        }
        if (! $request->isMethodSafe() || ! $access->allowsRoute((string) $request->route()?->getName())) {
            $guestFlow = $request->routeIs('booking.*', 'waitlist.*', 'vouchers.*');
            $description = match (true) {
                $guestFlow => __('admin_messages.readonly_client'),
                $request->routeIs('admin.google.*') => __('admin_messages.readonly_calendar'),
                $request->routeIs('admin.notifications') => __('admin_messages.readonly_notifications'),
                $request->routeIs('admin.settings', 'admin.settings.*') => __('admin_messages.readonly_settings'),
                $request->routeIs('admin.account', 'admin.account.*') => __('admin_messages.readonly_account'),
                default => __('admin_messages.readonly_action'),
            };

            return response()->view('admin.demo-restricted', ['description' => $description, 'guestFlow' => $guestFlow], 403)->header('Cache-Control', 'no-store, private');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
