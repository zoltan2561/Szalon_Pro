<!DOCTYPE html>
<html lang="hu">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">@if($salon->demo)<link rel="canonical" href="https://szalon.pro/">@endif<title>@yield('title','Mai nap') · SzalonPRO</title><link rel="icon" href="{{ asset('assets/branding/favicon.png') }}"><link rel="stylesheet" href="{{ asset('salon.css').'?v='.substr(hash_file('sha256', public_path('salon.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('premium.css').'?v='.substr(hash_file('sha256', public_path('premium.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('localized-fields.css').'?v='.substr(hash_file('sha256', public_path('localized-fields.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('upload-controls.css').'?v='.substr(hash_file('sha256', public_path('upload-controls.css')), 0, 12) }}">@if(request()->routeIs('admin.settings'))<link rel="stylesheet" href="{{ asset('settings-tabs.css').'?v='.substr(hash_file('sha256', public_path('settings-tabs.css')), 0, 12) }}">@endif<link rel="stylesheet" href="{{ asset('booking-experience.css').'?v='.substr(hash_file('sha256', public_path('booking-experience.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('admin-workspace.css').'?v='.substr(hash_file('sha256', public_path('admin-workspace.css')), 0, 12) }}"><link rel="stylesheet" href="{{ asset('mobile-experience.css').'?v='.substr(hash_file('sha256', public_path('mobile-experience.css')), 0, 12) }}">@if($demoViewer)<link rel="stylesheet" href="{{ asset('demo-navigation.css').'?v='.substr(hash_file('sha256', public_path('demo-navigation.css')), 0, 12) }}">@endif</head>
<body class="admin premium-admin {{ request()->routeIs('admin.today') ? 'admin-today-page' : '' }}{{ $demoViewer ? ' demo-viewer' : '' }}" @if($demoViewer) data-demo-readonly="true" @endif>
<a class="skip" href="#main">Ugrás a tartalomra</a>
<aside class="sidebar">
<a class="brand" href="{{ route('admin.today') }}" aria-label="Mai nap · {{ $salon->name }}"><span class="brand-mark"><img src="{{ asset('assets/branding/sp-mark.png') }}" alt="" width="31" height="31"></span><span>Szalon<span class="muted">PRO</span></span></a>
<div class="mobile-admin-identity"><strong>@yield('title', 'Mai nap')</strong><small>{{ $salon->name }}@if($salon->demo) · Demó@endif</small></div>
<div class="mobile-admin-actions">@include('components.booking-inbox')<button type="button" class="mobile-admin-account" data-open-more aria-label="Menü és fiók" aria-controls="admin-more-menu" aria-expanded="false"><x-icon name="user" /></button></div>
<p class="workspace-label">{{ $salon->name }}</p>
<nav aria-label="Munkafelület">
@foreach(['today'=>['clock','Mai nap'],'calendar'=>['calendar-blank','Naptár'],'guests'=>['users','Vendégeim']] as $key=>$item)
<a class="{{ request()->routeIs('admin.'.$key) ? 'active':'' }}" href="{{ route('admin.'.$key) }}" @if(request()->routeIs('admin.'.$key)) aria-current="page" @endif><x-icon :name="$item[0]" />{{ $item[1] }}</a>
@endforeach
@include('components.admin-links')
</nav>
<div class="sidebar-bottom">
<a href="{{ $demoGuestHomeUrl }}" target="_blank" rel="noopener">Weboldal előnézete ↗</a>
@php
    $roleLabel = $demoViewer ? 'Olvasó demófiók' : (auth()->user()->role === 'owner' ? 'Tulajdonos' : 'Munkatárs');
@endphp
<p>{{ auth()->user()->name }}@if(mb_strtolower(trim(auth()->user()->name)) !== mb_strtolower($roleLabel))<small>{{ $roleLabel }}</small>@endif</p>
<form method="post" action="{{ route('logout') }}">@csrf<button class="text-button">Kijelentkezés</button></form>
</div>
</aside>
<div class="admin-shell">
@if(session()->has('impersonator_id'))
<aside class="panel" aria-label="Főadmin támogatás">
    <strong>Főadminként vagy itt: {{ $salon->name }}</strong>
    <nav aria-label="Támogatói gyorslinkek">
        <a href="{{ route('admin.settings') }}">Arculat</a> · <a href="{{ route('admin.services') }}">Szolgáltatások</a> · <a href="{{ route('admin.staff') }}">Munkatársak</a> · <a href="{{ route('admin.google.index') }}">Google Naptár</a>
    </nav>
    <form method="post" action="{{ route('tenancy.impersonate.stop') }}">@csrf<button class="button secondary">Vissza a főadminba</button></form>
</aside>
@endif
@if($demoViewer)<details class="admin-demo-navigation" data-mobile-disclosure open><summary>Bemutatók és saját szalon <x-icon name="arrow-right" /></summary>@include('components.demo-navigation')</details>@endif
<header class="admin-top">
<span class="eyebrow">A SZALONOD, ÁTLÁTHATÓAN</span>
<div><span class="live-dot" aria-hidden="true"></span>{{ $salon->demo ? 'Bemutató környezet':'Munkafelület' }}</div>
@include('components.booking-inbox')
<form class="mobile-logout" method="post" action="{{ route('logout') }}">@csrf<button class="text-button">Kilépés</button></form>
</header>
<main id="main" class="admin-content">@include('components.flash')
@if($demoViewer)<details class="demo-viewer-banner"><summary><strong>Olvasó demó</strong><span>A mintaadatok védettek <x-icon name="arrow-right" /></span></summary><div><p>A naptárt és a munkafolyamatokat bejárhatod. A vendégek adatai mintaként jelennek meg, a mentési műveletek nem érhetők el.</p><form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="guest"><button class="button secondary">Vendégként is kipróbálom <x-icon name="arrow-right" /></button></form></div></details>@endif
@php
    $displayWarnings = collect($operationWarnings ?? [])->except($salon->demo ? ['mail', 'password_reset'] : []);
    if ($displayWarnings->has('mail')) {
        $displayWarnings->forget('password_reset');
    }
    $warningLabels = [
        'mail' => 'Az e-mail értesítések és a jelszó-visszaállító levelek küldése még nincs beállítva. Kérd az üzemeltető segítségét.',
        'password_reset_queue' => 'Néhány jelszó-visszaállító levél késik. Kérd az üzemeltető segítségét.',
        'password_reset' => 'A jelszó-visszaállító levelek küldését be kell állítani.',
        'sqlite_wal' => 'A foglalási adatbázis beállítását ellenőrizni kell. Kérd az üzemeltető segítségét.',
    ];
@endphp
@if($displayWarnings->isNotEmpty())<details class="notice compact-warning operation-status" aria-label="Működési figyelmeztetések"><summary>{{ $displayWarnings->count() }} működési teendő</summary><ul>@foreach($displayWarnings as $key => $warning)<li>{{ $warningLabels[$key] ?? $warning }}</li>@endforeach</ul><a href="{{ route('admin.notifications') }}">Állapot és teendők megnyitása →</a></details>@endif
@if(!$salon->demo && auth()->user()->role === 'owner' && request()->routeIs('admin.today'))
    @include('components.salon-setup')
@endif
@yield('content')@yield('day-review')</main>
<footer class="admin-footer">SzalonPRO · {{ config('salon.version') }} <span>Kevesebb szervezés. Több figyelem.</span>@if($salon->demo)@include('components.demo-footer')@endif</footer>
</div>
<nav class="mobile-admin-tabs" aria-label="Mobil munkafelület">
@foreach(['today'=>['clock','Ma'],'calendar'=>['calendar-blank','Naptár']] as $key=>$item)
<a href="{{ route('admin.'.$key) }}" @if(request()->routeIs('admin.'.$key)) aria-current="page" @endif><x-icon :name="$item[0]" /><span>{{ $item[1] }}</span></a>
@endforeach
@if(auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)<a class="mobile-new-booking" href="{{ route('admin.create') }}" aria-label="Új foglalás" @if(request()->routeIs('admin.create')) aria-current="page" @endif><x-icon name="calendar-blank" /><span>+ Új</span></a>@else<span class="mobile-tab-disabled" aria-label="Új foglaláshoz nincs jogosultság">Új foglalás</span>@endif
<a href="{{ route('admin.guests') }}" @if(request()->routeIs('admin.guests','admin.guest')) aria-current="page" @endif><x-icon name="users" /><span>Vendégek</span></a>
<button type="button" data-open-more aria-controls="admin-more-menu" aria-expanded="false" @if(!request()->routeIs('admin.today','admin.calendar','admin.guests','admin.guest','admin.create','admin.booking','admin.booking.*')) aria-current="page" @endif><x-icon name="list" /><span>Több</span></button>
</nav>
<dialog id="admin-more-menu" class="admin-more-sheet" aria-labelledby="admin-more-title"><div class="section-heading"><h2 id="admin-more-title">További lehetőségek</h2><form method="dialog"><button class="button secondary" aria-label="Menü bezárása">Bezárás</button></form></div><div class="more-account-info"><x-icon name="user" /><span><strong>{{ auth()->user()->name }}</strong><small>{{ $salon->name }} · {{ $roleLabel }}</small></span></div><nav aria-label="További menüpontok">@include('components.admin-links', ['compactMenu' => true])<a href="{{ $demoGuestHomeUrl }}"><x-icon name="eye" />Vendégoldal megnyitása</a></nav><form method="post" action="{{ route('logout') }}">@csrf<button class="button secondary full">{{ $demoViewer ? 'Kilépés a bemutatóból' : 'Kijelentkezés' }}</button></form><small class="more-build">SzalonPRO · {{ config('salon.version') }}</small></dialog>
<script src="{{ asset('localized-fields.js').'?v='.substr(hash_file('sha256', public_path('localized-fields.js')), 0, 12) }}" defer></script>
<script src="{{ asset('upload-controls.js').'?v='.substr(hash_file('sha256', public_path('upload-controls.js')), 0, 12) }}" defer></script>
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
