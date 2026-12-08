@php
    $isShowroomGuestHome = $salon->demo && ! $isDemoHub && request()->routeIs('home');
    $isShowroomBooking = $salon->demo && request()->routeIs('booking.*');
    $isShowroomForm = $salon->demo && ! request()->routeIs('home');
    $hasShowroomShell = $salon->demo && ! $isDemoHub;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @if(! $salon->demo && request()->routeIs('home', 'booking.form'))
        @include('components.tenant-seo')
    @else
        <meta name="description" content="{{ $isDemoHub ? __('hub.seo_description') : ($salon->demo ? ($salon->theme === 'barber' ? __('site.barber_bemutato_hajvagas_szakalligazitas_online_idopontfoglalas_es_olvas') : ($salon->theme === 'nails' ? __('site.kormos_bemutato_manikur_gellakk_mukorom_es_online_idopontfoglalas_mintaa') : __('site.szalonpro_online_idopontfoglalo_es_szalonkezelo_fodraszatoknak_barberekn'))) : $salon->tagline) }}">
    @endif
    <meta name="referrer" content="{{ request()->routeIs('home') && request()->getHost() === 'szalon.pro' && ! request()->query() ? 'strict-origin-when-cross-origin' : 'no-referrer' }}">@if($salon->demo)@include('components.demo-seo')@endif
    <title>@yield('title', $salon->name) · {{ $salon->demo ? 'SzalonPRO' : $salon->name }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/branding/favicon.png') }}">
    @if(request()->routeIs('home') && ($isDemoHub || (! $salon->demo && $brand['theme'] !== 'barber')))
        @foreach([400, 500] as $weight)
            <link rel="preload" as="font" type="font/woff2" href="{{ asset('assets/fonts/jost-latin-'.$weight.'-normal.woff2') }}" crossorigin>
        @endforeach
    @endif
    @if($salon->demo)
        @if($isDemoHub)
            <link rel="preload" as="font" type="font/woff2" href="{{ asset('assets/fonts/cormorant-garamond-latin-500-normal.woff2') }}" crossorigin>
            <link rel="preload" as="font" type="font/woff2" href="{{ asset('assets/fonts/cormorant-garamond-latin-500-italic.woff2') }}" crossorigin>
        @endif
        @php
            $styles = ['showroom-system.css'];
            if ($hasShowroomShell) {
                $styles[] = 'showroom-shell.css';
            }
            if ($isShowroomForm) {
                $styles[] = 'localized-fields.css';
                $styles[] = 'booking-experience.css';
            }
            $styles[] = $isDemoHub ? 'showroom-hub.css' : ($isShowroomForm ? 'showroom-booking.css' : 'showroom.css');
        @endphp
        @foreach($styles as $style)
            <link rel="stylesheet" href="{{ asset($style).'?v='.substr(hash_file('sha256', public_path($style)), 0, 12) }}">
        @endforeach
        @if($isShowroomGuestHome)
            @php($showroomHero = asset('assets/showroom-v171/'.$brand['theme'].'/hero'))
            <link rel="preload" as="image" href="{{ $showroomHero }}-800.webp" imagesrcset="{{ $showroomHero }}-480.webp 480w, {{ $showroomHero }}-800.webp 800w, {{ $showroomHero }}-1600.webp 1600w" imagesizes="(max-width: 700px) 100vw, 60vw" fetchpriority="high">
        @endif
    @else
        <link rel="preload" as="style" href="{{ asset('fonts.css') }}">
        @if(request()->routeIs('home') && $brand['custom_hero'])
            <link rel="preload" as="image" href="{{ $brand['hero'] }}" @if($srcset = app(\App\Services\ResponsiveSalonImages::class)->srcset($salon->hero_image)) imagesrcset="{{ $srcset }}" imagesizes="(max-width: 640px) 100vw, {{ $brand['layout'] === 'immersive' ? '100vw' : '55vw' }}" @endif fetchpriority="high">
        @endif
        <link rel="stylesheet" href="{{ asset('salon.css').'?v='.substr(hash_file('sha256', public_path('salon.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('premium.css').'?v='.substr(hash_file('sha256', public_path('premium.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('industry.css').'?v='.substr(hash_file('sha256', public_path('industry.css')), 0, 12) }}">
        <link rel="stylesheet" href="{{ asset('showroom-system.css').'?v='.substr(hash_file('sha256', public_path('showroom-system.css')), 0, 12) }}">
        @unless(request()->routeIs('home'))
            @foreach(['localized-fields.css', 'booking-experience.css', 'mobile-experience.css'] as $style)
                <link rel="stylesheet" href="{{ asset($style).'?v='.substr(hash_file('sha256', public_path($style)), 0, 12) }}">
            @endforeach
        @endunless
        <link rel="stylesheet" href="{{ asset('customer-salon.css').'?v='.substr(hash_file('sha256', public_path('customer-salon.css')), 0, 12) }}">
    @endif
</head>
<body class="public premium {{ $brand['theme'] }} font-{{ $brand['font'] }} layout-{{ $brand['layout'] }} {{ request()->routeIs('home') ? 'public-home' : 'public-inner' }} {{ request()->routeIs('login') ? 'login-page' : '' }}{{ request()->routeIs('booking.*') ? ' booking-page' : '' }}{{ $isDemoHub ? ' demo-hub' : '' }}{{ $brand['dark'] ? ' is-dark' : '' }}{{ $salon->demo ? ' showroom' : '' }}"
      @if($isShowroomGuestHome) data-showroom-home
      @elseif($isDemoHub) data-showroom-hub
      @elseif($isShowroomForm) data-showroom-form @if($isShowroomBooking) data-showroom-booking @endif
      @else style="--accent:{{ $brand['accent'] }};--on-accent:{{ $brand['on_accent'] }};--paper:{{ $brand['paper'] }};--ink:{{ $brand['ink'] }};--muted:{{ $brand['muted'] }};--soft:{{ $brand['secondary'] }};--secondary:{{ $brand['secondary'] }};--line:{{ $brand['line'] }};--radius:{{ $brand['radius'] }}px" @endif>
@unless($salon->demo) @include('components.language-switcher') @endunless
<a class="skip" href="#main">{{ __('site.ugras_a_tartalomra') }}</a>
@if($salon->demo && !$isDemoHub && !request()->routeIs('login'))
    @include('components.showroom-bar')
    <div class="demo-guest-shell">
@endif
@unless(request()->routeIs('login', 'owner-invite.*', 'password.*'))
@if($salon->demo && !$isDemoHub && !$isShowroomBooking && !request()->routeIs('home'))
<aside class="demo-flow-bar wrap" aria-label="{{ __('site.bemutato') }}"><span>{{ __('site.bemutato') }} {{ $brand['label'] }}</span><a href="{{ $demoGuestHomeUrl }}">{{ __('site.vissza_a_bemutatohoz') }} <x-icon name="arrow-right" /></a></aside>
@endif
@if($isDemoHub)
    @include('components.showroom-hub-header')
@elseif($hasShowroomShell)
    @include('components.showroom-header')
@else
<header class="public-header">
    <div class="header-inner wrap">
        <a class="brand" href="{{ $demoGuestHomeUrl }}">
            @include('components.salon-mark')
            <span>{{ $salon->name }}</span>
        </a>
        <nav class="desktop-nav" aria-label="{{ __('site.fomenu') }}">
            <a href="{{ $demoGuestHomeUrl }}#szolgaltatasok">{{ $brand['content']['nav_services'] }}</a><a href="{{ $demoGuestHomeUrl }}#rolunk">{{ $brand['content']['nav_about'] }}</a><a href="{{ $demoGuestHomeUrl }}#kapcsolat">{{ $brand['content']['nav_contact'] }}</a>
            <a class="button" href="{{ route('booking.form') }}">{{ $brand['cta_label'] }} <x-icon name="arrow-right" /></a>
        </nav>
        <details class="mobile-menu"><summary aria-label="{{ __('site.menu') }}"><x-icon name="list" /><span>{{ __('site.menu') }}</span></summary>
            <nav aria-label="{{ __('site.mobil_fomenu') }}"><a href="{{ $demoGuestHomeUrl }}#szolgaltatasok">{{ $brand['content']['nav_services'] }}</a><a href="{{ $demoGuestHomeUrl }}#rolunk">{{ $brand['content']['nav_about'] }}</a><a href="{{ $demoGuestHomeUrl }}#kapcsolat">{{ $brand['content']['nav_contact'] }}</a><a href="{{ route('booking.form') }}">{{ $brand['content']['nav_booking'] }}</a></nav>
        </details>
    </div>
</header>
@endif
@endunless
<main id="main">
    @include('components.flash')
    @if($demoViewer && !$isDemoHub)
    <aside class="demo-viewer-banner wrap"><div><strong>{{ __('site.most_az_olvaso_demofiokot_hasznalod') }}</strong><p>{{ __('site.a_vendegfoglalas_kiprobalasahoz_lepj_at_a_vendegoldalra') }}</p></div><form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="guest"><button class="button secondary">{{ __('site.vendegkent_kiprobalom') }} <x-icon name="arrow-right" /></button></form></aside>
    @endif
    @yield('content')
</main>
@unless(request()->routeIs('login', 'owner-invite.*', 'password.*'))
@if($isDemoHub)
    @include('components.showroom-hub-footer')
@elseif($hasShowroomShell)
    @include('components.showroom-footer')
@else
<footer class="public-footer wrap">
    <div>
        <a class="brand footer-brand" href="{{ $demoGuestHomeUrl }}">@include('components.salon-mark')<span>{{ $salon->name }}</span></a>
        @if(app()->getLocale() === $salon->default_locale && filled($brand['content']['footer_tagline']))
            <p>{{ $brand['content']['footer_tagline'] }}</p>
        @endif
    </div>
    <div><a href="{{ route('privacy') }}">{{ $brand['content']['footer_privacy'] }}</a><a href="{{ route('login') }}">{{ $brand['content']['footer_login'] }}</a><span class="muted">{{ $brand['content']['footer_credit'] }}</span></div>
</footer>
@endif
@endunless
@unless($isDemoHub || request()->routeIs('booking.*', 'waitlist.*', 'vouchers.*', 'login', 'privacy', 'password.*', 'owner-invite.*'))
<aside class="mobile-booking-bar" aria-label="{{ $brand['content']['nav_booking'] }}"><span>@if($isShowroomGuestHome){{ __('showroom.sample_time') }}<br><b>11:00</b>@else{{ $brand['content']['mobile_cta'] }}@endif</span><a class="button" href="{{ route('booking.form') }}">{{ $brand['cta_label'] }} <x-icon name="arrow-right" /></a></aside>
@endunless
@if($salon->demo && !$isDemoHub && !request()->routeIs('login'))</div>@endif
@unless(request()->routeIs('home'))<script src="{{ asset('localized-fields.js').'?v='.substr(hash_file('sha256', public_path('localized-fields.js')), 0, 12) }}" defer></script>@endunless
@unless($isShowroomGuestHome)
@include('components.booking-translations')
<script src="{{ asset('salon.js').'?v='.substr(hash_file('sha256', public_path('salon.js')), 0, 12) }}" defer></script>
@endunless
@if($isShowroomGuestHome)<script src="{{ asset('showroom-home.js').'?v='.substr(hash_file('sha256', public_path('showroom-home.js')), 0, 12) }}" defer></script>@endif
@if(request()->routeIs('booking.form', 'booking.rebook.form', 'booking.manage'))<script src="{{ asset('public-booking-refresh.js').'?v='.substr(hash_file('sha256', public_path('public-booking-refresh.js')), 0, 12) }}" defer></script>@endif
@if(request()->routeIs('booking.*', 'waitlist.*'))
<script src="{{ asset('booking-experience.js').'?v='.substr(hash_file('sha256', public_path('booking-experience.js')), 0, 12) }}" defer></script>
<script src="{{ asset('staff-picker.js').'?v='.substr(hash_file('sha256', public_path('staff-picker.js')), 0, 12) }}" defer></script>
<script src="{{ asset('booking-series.js').'?v='.substr(hash_file('sha256', public_path('booking-series.js')), 0, 12) }}" defer></script>
<script src="{{ asset('mobile-experience.js').'?v='.substr(hash_file('sha256', public_path('mobile-experience.js')), 0, 12) }}" defer></script>
@endif
@if(request()->routeIs('booking.success'))<script src="{{ asset('booking-link-copy.js').'?v='.substr(hash_file('sha256', public_path('booking-link-copy.js')), 0, 12) }}" defer></script>@endif
@if($isDemoHub)<script src="{{ asset('showroom-hub.js').'?v='.substr(hash_file('sha256', public_path('showroom-hub.js')), 0, 12) }}" defer></script>@endif
</body></html>
