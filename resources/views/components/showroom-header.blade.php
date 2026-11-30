<header class="showroom-header">
    <div class="showroom-header-inner">
        @include('components.showroom-brand')
        <nav class="showroom-desktop-nav" aria-label="{{ __('site.fomenu') }}">
            @include('components.showroom-nav-links')
        </nav>
        <details class="showroom-mobile-nav">
            <summary><x-icon name="list" /> {{ __('site.menu') }}</summary>
            <nav aria-label="{{ __('site.mobil_fomenu') }}">
                @include('components.showroom-nav-links')
            </nav>
        </details>
    </div>
</header>
