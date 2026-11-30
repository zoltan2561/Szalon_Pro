<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">@if($salon->demo)<link rel="canonical" href="https://szalon.pro/">@endif<title>@yield('title',__('labels.mai_nap')) {{ __('workspace.szalonpro') }}</title><link rel="icon" href="{{ asset('assets/branding/favicon.png') }}"><link rel="stylesheet" href="{{ asset('salon.css').'?v='.substr(hash_file('sha256', public_path('salon.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('premium.css').'?v='.substr(hash_file('sha256', public_path('premium.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('localized-fields.css').'?v='.substr(hash_file('sha256', public_path('localized-fields.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('upload-controls.css').'?v='.substr(hash_file('sha256', public_path('upload-controls.css')), 0, 12) }}">@if(request()->routeIs('admin.settings'))<link rel="stylesheet" href="{{ asset('settings-tabs.css').'?v='.substr(hash_file('sha256', public_path('settings-tabs.css')), 0, 12) }}">@endif<link rel="stylesheet" href="{{ asset('booking-experience.css').'?v='.substr(hash_file('sha256', public_path('booking-experience.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('admin-workspace.css').'?v='.substr(hash_file('sha256', public_path('admin-workspace.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('mobile-experience.css').'?v='.substr(hash_file('sha256', public_path('mobile-experience.css')), 0, 12) }}">@if($demoViewer)<link rel="stylesheet" href="{{ asset('demo-navigation.css').'?v='.substr(hash_file('sha256', public_path('demo-navigation.css')), 0, 12) }}">@endif@if(!$salon->demo && auth()->user()->role === 'owner')<link rel="stylesheet" href="{{ asset('owner-launch.css').'?v='.substr(hash_file('sha256', public_path('owner-launch.css')), 0, 12) }}">@endif</head>
<body data-workspace-text="{{ json_encode(__('admin_js')) }}" class="admin premium-admin {{ request()->routeIs('admin.today') ? 'admin-today-page' : '' }}{{ $demoViewer ? ' demo-viewer' : '' }}" @if($demoViewer) data-demo-readonly="true" @endif>
@if(count($salon->languages()) > 1 && !$demoViewer)
<form method="post" action="{{ route('admin.account.locale') }}" class="admin-language-picker">@csrf
<label>{{ __('salon.language') }} <select name="locale">@foreach($salon->languages() as $code)<option value="{{ $code }}" lang="{{ $code }}" @selected(app()->getLocale() === $code)>{{ ['hu' => 'Magyar', 'en' => 'English', 'uk' => 'Українська'][$code] }}</option>@endforeach</select></label>
<button type="submit">{{ __('salon.apply') }}</button></form>
@endif
<a class="skip" href="#main">{{ __('workspace.ugras_a_tartalomra') }}</a>
@php
    $launchSteps = !$salon->demo && auth()->user()->role === 'owner' ? app(\App\Services\SalonSetup::class)->steps($salon) : [];
    $launchPending = $launchSteps && !($salon->published && app(\App\Services\SalonSetup::class)->ready($launchSteps));
    $launchCount = count(array_filter($launchSteps, fn ($state) => $state === 'done'));
@endphp
<aside class="sidebar">
<a class="brand" href="{{ route('admin.today') }}" aria-label="{{ __('workspace.mai_nap') }} {{ $salon->name }}"><span class="brand-mark"><img src="{{ asset('assets/branding/sp-mark.png') }}" alt="" width="31" height="31"></span><span>{{ __('workspace.szalon') }}<span class="muted">{{ __('workspace.pro') }}</span></span></a>
<div class="mobile-admin-identity"><strong>@yield('title', __('labels.mai_nap'))</strong><small>{{ $salon->name }}@if($salon->demo) {{ __('workspace.demo') }}@endif</small></div>
<div class="mobile-admin-actions">@if($launchPending)<a class="launch-badge" href="{{ route('admin.launch') }}">{{ __('launch.badge', ['count' => $launchCount]) }}</a>@endif@include('components.booking-inbox')<button type="button" class="mobile-admin-account" data-open-more aria-label="{{ __('workspace.menu_es_fiok') }}" aria-controls="admin-more-menu" aria-expanded="false"><svg width="20" height="20" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M230.92,212c-15.23-26.33-38.7-45.21-66.09-54.16a72,72,0,1,0-73.66,0C63.78,166.78,40.31,185.66,25.08,212a8,8,0,1,0,13.85,8c18.84-32.56,52.14-52,89.07-52s70.23,19.44,89.07,52a8,8,0,1,0,13.85-8ZM72,96a56,56,0,1,1,56,56A56.06,56.06,0,0,1,72,96Z"/></svg></button></div>
<p class="workspace-label">{{ $salon->name }}</p>
<nav aria-label="{{ __('workspace.munkafelulet') }}">
@foreach(['today'=>['clock',__('labels.mai_nap')],'calendar'=>['calendar-blank',__('workspace.naptar')],'guests'=>['users',__('workspace.vendegeim')]] as $key=>$item)
<a class="{{ request()->routeIs('admin.'.$key) ? 'active':'' }}" href="{{ route('admin.'.$key) }}" @if(request()->routeIs('admin.'.$key)) aria-current="page" @endif><x-icon :name="$item[0]" />{{ $item[1] }}</a>
@endforeach
@include('components.admin-links')
@if($launchSteps)<a href="{{ route('admin.launch.welcome') }}">{{ __('launch.help') }}</a>@endif
</nav>
<div class="sidebar-bottom">
<a href="{{ $demoGuestHomeUrl }}" target="_blank" rel="noopener">{{ __('workspace.weboldal_elonezete') }}</a>
@php
    $roleLabel = $demoViewer ? __('workspace.olvaso_demofiok') : (auth()->user()->role === 'owner' ? __('labels.tulajdonos') : __('workspace.munkatars'));
@endphp
<p>{{ auth()->user()->name }}@if(mb_strtolower(trim(auth()->user()->name)) !== mb_strtolower($roleLabel))<small>{{ $roleLabel }}</small>@endif</p>
<form method="post" action="{{ route('logout') }}">@csrf<button class="text-button">{{ __('workspace.kijelentkezes') }}</button></form>
</div>
</aside>
<div class="admin-shell">
@if(session()->has('impersonator_id'))
<aside class="panel" aria-label="{{ __('workspace.foadmin_tamogatas') }}">
    <strong>{{ __('workspace.foadminkent_vagy_itt') }} {{ $salon->name }}</strong>
    <nav aria-label="{{ __('workspace.tamogatoi_gyorslinkek') }}">
        <a href="{{ route('admin.settings') }}">{{ __('workspace.arculat') }}</a> · <a href="{{ route('admin.services') }}">{{ __('workspace.szolgaltatasok') }}</a> · <a href="{{ route('admin.staff') }}">{{ __('workspace.munkatarsak_78845') }}</a> · <a href="{{ route('admin.google.index') }}">{{ __('workspace.google_naptar') }}</a>
    </nav>
    <form method="post" action="{{ route('tenancy.impersonate.stop') }}">@csrf<button class="button secondary">{{ __('workspace.vissza_a_foadminba') }}</button></form>
</aside>
@endif
@if($demoViewer)<details class="admin-demo-navigation" data-mobile-disclosure open><summary>{{ __('workspace.bemutatok_es_sajat_szalon') }} <x-icon name="arrow-right" /></summary>@include('components.demo-navigation')</details>@endif
<header class="admin-top">@if($launchPending)<a class="launch-badge" href="{{ route('admin.launch') }}">{{ __('launch.badge', ['count' => $launchCount]) }}</a>@endif
<span class="eyebrow">{{ __('workspace.a_szalonod_atlathatoan') }}</span>
<div><span class="live-dot" aria-hidden="true"></span>{{ $salon->demo ? __('workspace.bemutato_kornyezet'):__('workspace.munkafelulet') }}</div>
@include('components.booking-inbox')
<form class="mobile-logout" method="post" action="{{ route('logout') }}">@csrf<button class="text-button">{{ __('workspace.kilepes') }}</button></form>
</header>
<main id="main" class="admin-content">@include('components.flash')
@if($demoViewer)<details class="demo-viewer-banner"><summary><strong>{{ __('workspace.olvaso_demo_57931') }}</strong><span>{{ __('workspace.a_mintaadatok_vedettek') }} <x-icon name="arrow-right" /></span></summary><div><p>{{ __('workspace.a_naptart_es_a_munkafolyamatokat_bejarhatod_a_vendegek_adatai_mintakent') }}</p><form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="guest"><button class="button secondary">{{ __('workspace.vendegkent_is_kiprobalom') }} <x-icon name="arrow-right" /></button></form></div></details>@endif
@php
    $displayWarnings = collect($operationWarnings ?? [])->except($salon->demo ? ['mail', 'password_reset'] : []);
    if ($displayWarnings->has('mail')) {
        $displayWarnings->forget('password_reset');
    }
    $warningLabels = [
        'mail' => __('workspace.az_e_mail_ertesitesek_es_a_jelszo_visszaallito_levelek_kuldese_meg_nincs'),
        'password_reset_queue' => __('workspace.nehany_jelszo_visszaallito_level_kesik'),
        'password_reset' => __('workspace.a_jelszo_visszaallito_levelek_kuldeset_be_kell_allitani'),
        'sqlite_wal' => __('workspace.a_foglalasi_adatbazis_beallitasat_ellenorizni_kell'),
    ];
@endphp
@if($displayWarnings->isNotEmpty())<details class="notice compact-warning operation-status" aria-label="{{ __('workspace.mukodesi_figyelmeztetesek') }}"><summary>{{ __('salon.operational_count', ['count' => $displayWarnings->count()]) }}</summary><ul>@foreach($displayWarnings as $key => $warning)<li>{{ $warningLabels[$key] ?? $warning }}</li>@endforeach</ul><a href="{{ route('admin.notifications') }}">{{ __('workspace.allapot_es_teendok_megnyitasa') }}</a></details>@endif
@if($launchPending && request()->routeIs('admin.today'))
    @include('components.salon-setup')
@elseif($launchPending && request()->routeIs('admin.launch.edit', 'admin.settings', 'admin.services', 'admin.staff'))
    <nav class="launch-return"><a href="{{ route('admin.launch') }}">{{ __('launch.back', ['count' => $launchCount]) }}</a>
    @if(session('success'))<a href="{{ route('admin.launch') }}">{{ __('launch.next') }}</a>@endif</nav>
@endif
@yield('content')@yield('day-review')</main>
<footer class="admin-footer">{{ __('workspace.szalonpro_badd9') }} {{ config('salon.version') }} <span>{{ __('workspace.kevesebb_szervezes_tobb_figyelem') }}</span>@if($salon->demo)@include('components.demo-footer')@endif</footer>
</div>
<nav class="mobile-admin-tabs" aria-label="{{ __('workspace.mobil_munkafelulet') }}">
@foreach(['today'=>['clock',__('labels.ma')],'calendar'=>['calendar-blank',__('workspace.naptar')]] as $key=>$item)
<a href="{{ route('admin.'.$key) }}" @if(request()->routeIs('admin.'.$key)) aria-current="page" @endif><x-icon :name="$item[0]" /><span>{{ $item[1] }}</span></a>
@endforeach
@if(auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)<a class="mobile-new-booking" href="{{ route('admin.create') }}" aria-label="{{ __('workspace.uj_foglalas_55879') }}" @if(request()->routeIs('admin.create')) aria-current="page" @endif><x-icon name="calendar-blank" /><span>{{ __('workspace.uj') }}</span></a>@else<span class="mobile-tab-disabled" aria-label="{{ __('workspace.uj_foglalashoz_nincs_jogosultsag') }}">{{ __('workspace.uj_foglalas_55879') }}</span>@endif
<a href="{{ route('admin.guests') }}" @if(request()->routeIs('admin.guests','admin.guest')) aria-current="page" @endif><x-icon name="users" /><span>{{ __('workspace.vendegek_93b04') }}</span></a>
<button type="button" data-open-more aria-controls="admin-more-menu" aria-expanded="false" @if(!request()->routeIs('admin.today','admin.calendar','admin.guests','admin.guest','admin.create','admin.booking','admin.booking.*')) aria-current="page" @endif><x-icon name="list" /><span>{{ __('workspace.tobb') }}</span></button>
</nav>
<dialog id="admin-more-menu" class="admin-more-sheet" aria-labelledby="admin-more-title"><div class="section-heading"><h2 id="admin-more-title">{{ __('workspace.tovabbi_lehetosegek') }}</h2><form method="dialog"><button class="button secondary" aria-label="{{ __('workspace.menu_bezarasa') }}">{{ __('workspace.bezaras') }}</button></form></div><div class="more-account-info"><x-icon name="user" /><span><strong>{{ auth()->user()->name }}</strong><small>{{ $salon->name }} · {{ $roleLabel }}</small></span></div><nav aria-label="{{ __('workspace.tovabbi_menupontok') }}">@include('components.admin-links', ['compactMenu' => true])@if($launchSteps)<a href="{{ route('admin.launch.welcome') }}">{{ __('launch.help') }}</a>@endif<a href="{{ $demoGuestHomeUrl }}"><x-icon name="eye" />{{ __('workspace.vendegoldal_megnyitasa') }}</a></nav><form method="post" action="{{ route('logout') }}">@csrf<button class="button secondary full">{{ $demoViewer ? __('workspace.kilepes_a_bemutatobol') : __('workspace.kijelentkezes') }}</button></form><small class="more-build">{{ __('workspace.szalonpro_badd9') }} {{ config('salon.version') }}</small></dialog>
<script src="{{ asset('localized-fields.js').'?v='.substr(hash_file('sha256', public_path('localized-fields.js')), 0, 12) }}" defer></script>
<script src="{{ asset('upload-controls.js').'?v='.substr(hash_file('sha256', public_path('upload-controls.js')), 0, 12) }}" defer></script>
@include('components.booking-translations')
<script src="{{ asset('salon.js').'?v='.substr(hash_file('sha256', public_path('salon.js')), 0, 12) }}" defer></script>
<script src="{{ asset('booking-experience.js').'?v='.substr(hash_file('sha256', public_path('booking-experience.js')), 0, 12) }}" defer></script>
<script src="{{ asset('staff-picker.js').'?v='.substr(hash_file('sha256', public_path('staff-picker.js')), 0, 12) }}" defer></script>
<script src="{{ asset('booking-series.js').'?v='.substr(hash_file('sha256', public_path('booking-series.js')), 0, 12) }}" defer></script>
<script src="{{ asset('admin-live-filters.js').'?v='.substr(hash_file('sha256', public_path('admin-live-filters.js')), 0, 12) }}" defer></script>
@if(request()->routeIs('admin.booking'))<script src="{{ asset('admin-appointment-refresh.js').'?v='.substr(hash_file('sha256', public_path('admin-appointment-refresh.js')), 0, 12) }}" defer></script>@endif
@if(request()->routeIs('admin.booking', 'admin.booking.reorganize.preview'))<script src="{{ asset('booking-reorganization.js').'?v='.substr(hash_file('sha256', public_path('booking-reorganization.js')), 0, 12) }}" defer></script>@endif
@if(request()->routeIs('admin.settings'))<script src="{{ asset('settings-tabs.js').'?v='.substr(hash_file('sha256', public_path('settings-tabs.js')), 0, 12) }}" defer></script>@endif
@if(request()->routeIs('admin.settings'))<script src="{{ asset('appearance-preview.js').'?v='.substr(hash_file('sha256', public_path('appearance-preview.js')), 0, 12) }}" defer></script>@endif
<script src="{{ asset('mobile-experience.js').'?v='.substr(hash_file('sha256', public_path('mobile-experience.js')), 0, 12) }}" defer></script>
@unless($demoViewer)<script src="{{ asset('booking-inbox.js').'?v='.substr(hash_file('sha256', public_path('booking-inbox.js')), 0, 12) }}" defer></script>@endunless
@if($demoViewer)<script src="{{ asset('demo-readonly.js').'?v='.substr(hash_file('sha256', public_path('demo-readonly.js')), 0, 12) }}" defer></script>@endif
</body></html>
