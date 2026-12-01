<header class="hub-header">
    <div class="hub-wrap">
        <a class="hub-wordmark" href="{{ route('home') }}">SzalonPRO</a>
        <nav class="hub-desktop-nav" aria-label="{{ __('site.fomenu') }}">
            <a href="#szakagak">{{ __('site.szakagi_demok') }}</a>
            <a href="#napi-munka">{{ __('site.napi_munka') }}</a>
            <a href="#arak">{{ __('site.arak_39790') }}</a>
            <a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('header') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>
        </nav>
        <details class="hub-language"><summary>{{ strtoupper(app()->getLocale()) }}</summary>
            @include('components.language-switcher', ['languageOptions' => \App\Models\Salon::SupportedLocales])
        </details>
        <details class="hub-mobile-nav">
            <summary>{{ __('site.menu') }} <x-icon name="list" /></summary>
            <nav aria-label="{{ __('site.mobil_fomenu') }}">
                <a href="{{ $demoGuestHomeUrl }}">{{ __('site.vendegkent_kiprobalom') }}</a>
                <a href="#szakagak">{{ __('site.szakagi_demok') }}</a>
                <a href="#napi-munka">{{ __('site.napi_munka') }}</a>
                <a href="#sajat-arculat">{{ __('site.tulajdonosi_bemutato') }}</a>
                <a href="#arak">{{ __('site.arak_39790') }}</a>
                <a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('header') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>
            </nav>
        </details>
    </div>
</header>
