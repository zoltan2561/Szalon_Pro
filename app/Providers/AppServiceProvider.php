<?php

namespace App\Providers;

use App\Models\Salon;
use App\Services\BookingInbox;
use App\Services\Branding;
use App\Services\DemoAccess;
use App\Services\OperationsAlerts;
use App\Services\OperationsHealth;
use App\Services\TenantContext;
use App\Services\TenantHostProbe;
use App\Services\TenantPresenceVerifier;
use App\Services\TenantReachability;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Pagination\Paginator;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
        $this->app->singleton(OperationsAlerts::class);
        $this->app->bind(TenantHostProbe::class, TenantReachability::class);
        $this->app->extend('validation.presence', fn ($verifier, $app) => new TenantPresenceVerifier($app['db']));
    }

    public function boot(): void
    {
        Event::listen(MessageLogged::class, [OperationsAlerts::class, 'logged']);
        Event::listen(ScheduledTaskFailed::class, [OperationsAlerts::class, 'scheduled']);
        Event::listen(JobFailed::class, [OperationsAlerts::class, 'failedJob']);
        Paginator::defaultView('components.pagination');

        Event::listen(MessageSending::class, function (MessageSending $event): ?bool {
            $tenant = app(TenantContext::class)->tenant();
            if ($tenant && (int) $tenant->id !== 1 && in_array($tenant->slug, ['barber', 'nails'], true)
                && Salon::where('demo', true)->exists()) {
                return false;
            }

            return null;
        });

        Queue::createPayloadUsing(fn (): array => ['tenant_id' => app(TenantContext::class)->id()]);
        View::composer(['errors.*', 'errors::*'], function (\Illuminate\View\View $view): void {
            $context = request()->attributes->get('error_contact');
            if (! is_array($context)) {
                try {
                    $salon = request()->attributes->get('current_salon');
                    if (! $salon && app(TenantContext::class)->isCentralHost()) {
                        $salon = Salon::query()->first(['name', 'phone', 'email']);
                    }
                } catch (\Throwable) {
                    $salon = null;
                }
                $context = ['errorSalonName' => $salon?->name, 'errorPhone' => $salon?->phone, 'errorEmail' => $salon?->email];
                request()->attributes->set('error_contact', $context);
            }
            $view->with($context);
        });
        View::composer('layouts.admin', function ($view): void {
            $view->with('bookingInbox', app(BookingInbox::class)->summary(auth()->user()));
            $view->with('operationWarnings', auth()->user()?->role === 'owner' && ! auth()->user()->isDemoViewer() ? app(OperationsHealth::class)->warnings() : []);
        });
        RateLimiter::for('login', fn (Request $r) => [Limit::perMinute(5)->by($r->ip()), Limit::perMinute(5)->by(strtolower(is_string($r->input('email')) ? $r->input('email') : '').'|'.$r->ip())]);
        RateLimiter::for('booking', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('booking-form', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('waitlist-join', fn (Request $request) => [Limit::perHour(5)->by('waitlist-ip:'.$request->ip()), Limit::perHour(3)->by('waitlist-contact:'.hash('sha256', mb_strtolower((string) $request->input('email', $request->input('phone', '')))))]);
        RateLimiter::for('booking-submission', function (Request $request): array {
            $limits = [
                Limit::perMinute(8)->by('minute:'.$request->ip()),
                Limit::perHour(30)->by('hour:'.$request->ip()),
            ];
            $email = $request->input('email');
            if (is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
                $limits[] = Limit::perHour(6)->by('booking-recipient:'.hash('sha256', mb_strtolower(trim($email))));
            }

            return $limits;
        });
        RateLimiter::for('password-reset-link', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? mb_strtolower(trim($email)) : '';

            return [Limit::perHour(5)->by('reset-ip:'.$request->ip()), Limit::perHour(5)->by('reset-email:'.hash('sha256', $email))];
        });
        RateLimiter::for('password-reset-save', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        View::composer(['layouts.*', 'public.*', 'admin.*', 'auth.*'], function ($view): void {
            $salon = Salon::current();
            $branding = app(Branding::class);
            $demoHubEnabled = $salon->demo && $salon->theme === 'salon' && (bool) config('salon.demo_hub');
            if (! request()->attributes->has('demo_access_available')) {
                request()->attributes->set('demo_access_available', app(DemoAccess::class)->available());
            }
            $view->with('salon', $salon)->with('brand', $branding->forSalon($salon))->with('demoUrls', $branding->demoUrls())->with('demoSalesContactUrl', $branding->demoSalesContactUrl())
                ->with('demoGuestUrls', $branding->demoGuestUrls())->with('demoMarketingUrl', $branding->demoMarketingUrl())
                ->with('demoStyleLabel', __('site.'.(['salon' => 'fodraszat', 'barber' => 'barber', 'nails' => 'kormos'][$salon->theme] ?? 'fodraszat')))
                ->with('demoViewer', auth()->user()?->isDemoViewer() ?? false)
                ->with('demoAccessAvailable', request()->attributes->get('demo_access_available'))
                ->with('isDemoHub', $demoHubEnabled && request()->routeIs('home') && request()->query('view') !== 'guest')
                ->with('demoOverviewUrl', route('home').'#'.($demoHubEnabled ? 'napi-munka' : 'rendszer'))
                ->with('demoGuestHomeUrl', route('home', $demoHubEnabled ? ['view' => 'guest'] : []));
        });
    }
}
