@php($isShowroomGuestHome = $salon->demo && ! $isDemoHub && request()->routeIs('home'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="{{ $salon->demo ? ($salon->theme === 'barber' ? __('site.barber_bemutato_hajvagas_szakalligazitas_online_idopontfoglalas_es_olvas') : ($salon->theme === 'nails' ? __('site.kormos_bemutato_manikur_gellakk_mukorom_es_online_idopontfoglalas_mintaa') : __('site.szalonpro_online_idopontfoglalo_es_szalonkezelo_fodraszatoknak_barberekn'))) : $salon->tagline }}"><meta name="referrer" content="no-referrer">@if($salon->demo)@include('components.demo-seo')@endif
    <title>@yield('title', $salon->name) · {{ $salon->demo ? 'SzalonPRO' : $salon->name }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/branding/favicon.png') }}">
    @unless($isShowroomGuestHome)
    <link rel="preload" as="style" href="{{ asset('fonts.css') }}">
    @if(request()->routeIs('home') && !$isDemoHub && $brand['custom_hero'])
        <link rel="preload" as="image" href="{{ $brand['hero'] }}" @if($srcset = app(\App\Services\ResponsiveSalonImages::class)->srcset($salon->hero_image)) imagesrcset="{{ $srcset }}" imagesizes="(max-width: 640px) 100vw, {{ $brand['layout'] === 'immersive' ? '100vw' : '55vw' }}" @endif fetchpriority="high">
    @endif
    <link rel="stylesheet" href="{{ asset('salon.css').'?v='.substr(hash_file('sha256', public_path('salon.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('premium.css').'?v='.substr(hash_file('sha256', public_path('premium.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('industry.css').'?v='.substr(hash_file('sha256', public_path('industry.css')), 0, 12) }}">
    @endunless
    @if($isShowroomGuestHome)
        @php($showroomHero = asset('assets/showroom/'.$brand['theme'].'/hero'))
        <link rel="preload" as="image" href="{{ $showroomHero }}-800.webp" imagesrcset="{{ $showroomHero }}-480.webp 480w, {{ $showroomHero }}-800.webp 800w, {{ $showroomHero }}-1600.webp 1600w" imagesizes="(max-width: 700px) 100vw, 60vw" fetchpriority="high">
    @else
        @include('components.language-switcher')
    @endif
@unless(request()->routeIs('home'))<link rel="stylesheet" href="{{ asset('localized-fields.css').'?v='.substr(hash_file('sha256', public_path('localized-fields.css')), 0, 12) }}">
<link rel="stylesheet" href="{{ asset('booking-experience.css').'?v='.substr(hash_file('sha256', public_path('booking-experience.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('mobile-experience.css').'?v='.substr(hash_file('sha256', public_path('mobile-experience.css')), 0, 12) }}">@endunless @if($salon->demo && !$isShowroomGuestHome)<link rel="stylesheet" href="{{ asset('demo.css').'?v='.substr(hash_file('sha256', public_path('demo.css')), 0, 12) }}">@endif@if($salon->demo && !$isShowroomGuestHome)<link rel="stylesheet" href="{{ asset('demo-navigation.css').'?v='.substr(hash_file('sha256', public_path('demo-navigation.css')), 0, 12) }}">@endif@if($salon->demo)<link rel="stylesheet" href="{{ asset('showroom.css').'?v='.substr(hash_file('sha256', public_path('showroom.css')), 0, 12) }}">@endif</head>
<body class="public premium {{ $brand['theme'] }} font-{{ $brand['font'] }} layout-{{ $brand['layout'] }} {{ request()->routeIs('home') ? 'public-home' : 'public-inner' }} {{ request()->routeIs('login') ? 'login-page' : '' }}{{ request()->routeIs('booking.*') ? ' booking-page' : '' }}{{ $isDemoHub ? ' demo-hub' : '' }}{{ $brand['dark'] ? ' is-dark' : '' }}{{ $salon->demo ? ' showroom' : '' }}"
      @if($isShowroomGuestHome) data-showroom-home @elseif($salon->demo && request()->routeIs('booking.*')) data-showroom-booking @else style="--accent:{{ $brand['accent'] }};--on-accent:{{ $brand['on_accent'] }};--paper:{{ $brand['paper'] }};--ink:{{ $brand['ink'] }};--muted:{{ $brand['muted'] }};--soft:{{ $brand['secondary'] }};--secondary:{{ $brand['secondary'] }};--line:{{ $brand['line'] }};--radius:{{ $brand['radius'] }}px" @endif>
@if($isShowroomGuestHome) @include('components.language-switcher') @endif
<a class="skip" href="#main">{{ __('site.ugras_a_tartalomra') }}</a>
@if($salon->demo && !$isDemoHub && !request()->routeIs('login'))
    @include('components.showroom-bar')
    <div class="demo-guest-shell">
@endif
@unless(request()->routeIs('login', 'owner-invite.*', 'password.*'))
@if($salon->demo && !$isDemoHub && !request()->routeIs('home'))
<div class="demo-flow-bar wrap"><span>{{ __('site.bemutato') }} {{ $brand['label'] }}</span><a href="{{ $demoGuestHomeUrl }}">{{ __('site.vissza_a_bemutatohoz') }} <x-icon name="arrow-right" /></a></div>
@endif
<header class="public-header">
    <div class="header-inner wrap">
        <a class="brand" href="{{ $isDemoHub ? route('home') : $demoGuestHomeUrl }}">
            @include('components.salon-mark')
            <span>{{ $isDemoHub ? 'SzalonPRO' : ($salon->demo ? __('showroom.'.$brand['theme'].'_name') : $salon->name) }}</span>
        </a>
        <nav class="desktop-nav" aria-label="{{ __('site.fomenu') }}">
            @if($isDemoHub)
            <a href="#szakagak">{{ __('site.szakagi_demok') }}</a><a href="#napi-munka">{{ __('site.napi_munka') }}</a><a href="#arak">{{ __('site.arak_39790') }}</a>@if($demoSalesContactUrl)<a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('header') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>@endif
            @else
            <a href="{{ $demoGuestHomeUrl }}#szolgaltatasok">{{ $brand['content']['nav_services'] }}</a><a href="{{ $demoGuestHomeUrl }}#rolunk">{{ $brand['content']['nav_about'] }}</a>@if($salon->demo)<a href="{{ $demoOverviewUrl }}">{{ __('site.a_rendszer') }}</a>@endif<a href="{{ $demoGuestHomeUrl }}#kapcsolat">{{ $brand['content']['nav_contact'] }}</a>
            <a class="button" href="{{ route('booking.form') }}">{{ $brand['cta_label'] }} <x-icon name="arrow-right" /></a>
            @endif
        </nav>
        <details class="mobile-menu"><summary aria-label="{{ __('site.menu') }}"><x-icon name="list" /><span>{{ __('site.menu') }}</span></summary>
            <nav aria-label="{{ __('site.mobil_fomenu') }}">@if($isDemoHub)<a href="#szakagak">{{ __('site.szakagi_demok') }}</a><a href="#napi-munka">{{ __('site.tulajdonosi_bemutato') }}</a><a href="#sajat-arculat">{{ __('site.sajat_arculat') }}</a><a href="#arak">{{ __('site.arak_39790') }}</a>@if($demoSalesContactUrl)<a href="{{ app(\App\Services\DemoJourney::class)->contact('header') }}">{{ __('site.sajat_szalont_szeretnek') }}</a>@endif @else<a href="{{ $demoGuestHomeUrl }}#szolgaltatasok">{{ $brand['content']['nav_services'] }}</a><a href="{{ $demoGuestHomeUrl }}#rolunk">{{ $brand['content']['nav_about'] }}</a>@if($salon->demo)<a href="{{ $demoOverviewUrl }}">{{ __('site.a_rendszer') }}</a>@endif<a href="{{ $demoGuestHomeUrl }}#kapcsolat">{{ $brand['content']['nav_contact'] }}</a>@endif<a href="{{ $isDemoHub ? $demoGuestHomeUrl : route('booking.form') }}">{{ $isDemoHub ? __('site.vendegkent_kiprobalom') : $brand['content']['nav_booking'] }}</a></nav>
        </details>
    </div>
</header>
@endunless
<main id="main">
    @include('components.flash')
    @if($demoViewer && !$isDemoHub)
    <aside class="demo-viewer-banner wrap"><div><strong>{{ __('site.most_az_olvaso_demofiokot_hasznalod') }}</strong><p>{{ __('site.a_vendegfoglalas_kiprobalasahoz_lepj_at_a_vendegoldalra') }}</p></div><form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="guest"><button class="button secondary">{{ __('site.vendegkent_kiprobalom') }} <x-icon name="arrow-right" /></button></form></aside>
    @endif
    @yield('content')
</main>
@unless(request()->routeIs('login', 'owner-invite.*', 'password.*'))
<footer class="public-footer wrap">
    <div>
        <a class="brand footer-brand" href="{{ $isDemoHub ? route('home') : $demoGuestHomeUrl }}">@include('components.salon-mark')<span>{{ $isDemoHub ? 'SzalonPRO' : ($salon->demo ? __('showroom.'.$brand['theme'].'_name') : $salon->name) }}</span></a>
        @if($isDemoHub)
            <p>{{ __('site.vendegfoglalas_es_napi_szalonkezeles_a_sajat_arculatoddal') }}</p>
        @elseif(app()->getLocale() === $salon->default_locale && filled($brand['content']['footer_tagline']))
            <p>{{ $brand['content']['footer_tagline'] }}</p>
        @endif
    </div>
    <div><a href="{{ route('privacy') }}">{{ $salon->demo ? __('site.demo_adatkezelesi_minta') : $brand['content']['footer_privacy'] }}</a><a href="{{ route('login') }}">{{ $brand['content']['footer_login'] }}</a>@unless($salon->demo)<span class="muted">{{ $brand['content']['footer_credit'] }}</span>@endunless</div>
@if($salon->demo)<p>{{ __('showroom.note') }}</p>@include('components.demo-footer')@endif
</footer>
@endunless
@unless(request()->routeIs('booking.*', 'waitlist.*', 'vouchers.*', 'login', 'privacy', 'password.*', 'owner-invite.*'))
<div class="mobile-booking-bar"><span>{{ $isDemoHub ? __('site.a_te_szakmad') : $brand['content']['mobile_cta'] }}</span><a class="button" href="{{ $isDemoHub ? '#szakagak' : route('booking.form') }}">{{ $isDemoHub ? __('site.megnezem_a_demokat') : $brand['cta_label'] }} <x-icon name="arrow-right" /></a></div>
@endunless
@if($salon->demo && !$isDemoHub && !request()->routeIs('login'))</div>@endif
@unless(request()->routeIs('home'))<script src="{{ asset('localized-fields.js').'?v='.substr(hash_file('sha256', public_path('localized-fields.js')), 0, 12) }}" defer></script>@endunless
@unless($isShowroomGuestHome)
@include('components.booking-translations')
<script src="{{ asset('salon.js').'?v='.substr(hash_file('sha256', public_path('salon.js')), 0, 12) }}" defer></script>
@endunless
@if(request()->routeIs('booking.form', 'booking.rebook.form', 'booking.manage'))<script src="{{ asset('public-booking-refresh.js').'?v='.substr(hash_file('sha256', public_path('public-booking-refresh.js')), 0, 12) }}" defer></script>@endif
@if(request()->routeIs('booking.*', 'waitlist.*'))
<script src="{{ asset('booking-experience.js').'?v='.substr(hash_file('sha256', public_path('booking-experience.js')), 0, 12) }}" defer></script>
<script src="{{ asset('staff-picker.js').'?v='.substr(hash_file('sha256', public_path('staff-picker.js')), 0, 12) }}" defer></script>
<script src="{{ asset('booking-series.js').'?v='.substr(hash_file('sha256', public_path('booking-series.js')), 0, 12) }}" defer></script>
<script src="{{ asset('mobile-experience.js').'?v='.substr(hash_file('sha256', public_path('mobile-experience.js')), 0, 12) }}" defer></script>
@endif
@if(request()->routeIs('booking.success'))<script src="{{ asset('booking-link-copy.js').'?v='.substr(hash_file('sha256', public_path('booking-link-copy.js')), 0, 12) }}" defer></script>@endif
</body></html>
