<?php

namespace App\Providers\Filament;

use App\Filament\Salon\Pages\Workspace;
use App\Models\Salon;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Contracts\View\View;

class SalonPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('salon')
            ->path('szalon-admin')
            ->brandName(fn (): string => Salon::current()->name)
            ->login()
            ->brandLogo(fn (): View => view('components.panel-brand', ['label' => 'SzalonPRO · Saját szalon']))
            ->brandLogoHeight('2.5rem')
            ->font('DM Sans', url: fn (): string => asset('fonts.css'), provider: LocalFontProvider::class)
            ->colors(['primary' => '#314f42'])
            ->pages([Workspace::class])
            ->middleware(['web', DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class], isPersistent: true);
    }
}
