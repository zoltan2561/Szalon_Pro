<?php

namespace App\Providers\Filament;

use App\Filament\SuperAdmin\Resources\TenantResource;
use App\Filament\SuperAdmin\Resources\TrialRequestResource;
use App\Http\Middleware\EnsureCentralHost;
use App\Http\Middleware\SuperAdminAccess;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Contracts\View\View;

class SuperAdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('super')
            ->path('foadmin')
            ->brandName('SzalonPRO · Főadmin')
            ->login()
            ->homeUrl(fn (): string => TenantResource::getUrl('index'))
            ->brandLogo(fn (): View => view('components.panel-brand', ['label' => 'SzalonPRO · Főadmin']))
            ->brandLogoHeight('2.5rem')
            ->font('DM Sans', url: fn (): string => asset('fonts.css'), provider: LocalFontProvider::class)
            ->colors(['primary' => '#314f42'])
            ->resources([TenantResource::class, TrialRequestResource::class])
            ->middleware(['web', EnsureCentralHost::class, DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class, SuperAdminAccess::class], isPersistent: true);
    }
}
