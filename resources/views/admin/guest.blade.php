@extends('layouts.admin')
@section('title',__('workspace.vendeg_adatlapja_04a59'))
@section('guest-policy')
@if($salon->featureEnabled('no_show_protection'))<p class="{{ $noShowCount ? 'notice' : 'muted' }}">{{ __('workspace.nem_jelent_meg_b400d') }} <strong>{{ $noShowCount }}</strong> {{ __('workspace.alkalom_a_szamlalo_a_szamodra_lathato_foglalasokat_mutatja') }}</p>@endif
@endsection
@section('content')<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.vendeg_adatlapja_dab35') }}{{ $guest->id }}</p><h1>{{ $guest->name }}</h1><div class="guest-contact-actions">@if(!$demoViewer && $guest->phone)<a class="button secondary" href="tel:{{ preg_replace('/[^+0-9]/', '', $guest->phone) }}">{{ __('workspace.vendeg_hivasa') }}</a>@endif @if(!$demoViewer && $guest->email)<a href="mailto:{{ $guest->email }}">{{ $guest->email }}</a>@endif</div></div>@if(! $guest->anonymized_at && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings))<a class="button" href="{{ route('admin.create',(($lastVisit ?? $upcomingBookings->first() ?? $bookings->first())?->rebookingParameters() ?? ['guest_id' => $guest->id])) }}">{{ __('workspace.ujrafoglalas_cce0a') }}</a>
@endif
</div>@if($duplicates)<div class="notice">{{ $duplicates }} {{ __('workspace.masik_kartonon_egyezo_elerhetoseg_szerepel_a_rendszer_nem_vonja_ossze_ok') }}</div>
@endif

@yield('guest-policy')
@if(auth()->user()->canViewGuestNotes())<section class="panel guest-professional-notes"><h2>{{ __('workspace.szakmai_megjegyzes') }}</h2><p class="preserve">{{ $guest->notes ?: __('workspace.meg_nincs_szakmai_megjegyzes') }}</p>@unless($guest->anonymized_at)<details @if($errors->has('notes')) open @endif><summary>{{ __('workspace.megjegyzes_szerkesztese') }}</summary><form method="post" action="{{ route('admin.notes',$guest) }}">@csrf<p class="muted">{{ __('workspace.csak_a_szolgaltatashoz_szukseges_megjegyzest_rogzits_egeszsegugyi_vagy_m') }}</p><label>{{ __('workspace.megjegyzes') }}<textarea name="notes" rows="3" maxlength="3000">{{ old('notes',$guest->notes) }}</textarea></label><button class="button secondary">{{ __('workspace.megjegyzes_mentese') }}</button></form></details>@endunless</section>@endif
<section class="panel"><h2>{{ __('workspace.kovetkezo_alkalmak') }}</h2>@include('components.guest-appointments', ['appointments' => $upcomingBookings, 'emptyMessage' => __('workspace.nincs_kozelgo_foglalas_az_ujrafoglalas_gombbal_uj_idopontot_kereshetsz')])</section>
@if(!$guest->anonymized_at && (auth()->user()->role==='owner' || auth()->user()->can_manage_bookings))
<details class="panel"><summary>{{ __('workspace.kapcsolati_adatok_modositasa') }}</summary><form method="post" action="{{ route('admin.contact',$guest) }}">@csrf
<label>{{ __('workspace.nev') }}<input name="name" value="{{ old('name',$guest->name) }}" required maxlength="120"></label>
<div class="form-grid"><label>{{ __('workspace.e_mail_cim') }} <span class="muted">{{ __('workspace.opcionalis') }}</span><input name="email" type="email" value="{{ old('email',$guest->email) }}"></label><label>{{ __('workspace.telefon') }}<input name="phone" value="{{ old('phone',$guest->phone) }}" maxlength="40"></label></div>
<button class="button secondary">{{ __('workspace.kapcsolati_adatok_mentese') }}</button></form></details>
@endif
<details class="panel guest-history"><summary>{{ __('workspace.latogatasi_elozmenyek_85c35') }} {{ $pastBookings->count() }}</summary>@include('components.guest-appointments', ['appointments' => $pastBookings, 'emptyMessage' => __('workspace.meg_nincs_lezart_latogatas')])</details>
@if(!$demoViewer && auth()->user()->role==='owner' && ($salon->featureEnabled('passes') || $salon->featureEnabled('loyalty')))@include('admin.guest-benefits')@endif

@if(!$demoViewer && auth()->user()->role==='owner')<details class="panel"><summary>{{ __('workspace.adatkezelesi_muveletek') }}</summary><p>{{ __('workspace.megorzesi_iranyelv') }} {{ $salon->retention_days }} {{ __('workspace.nap_a_torlest_az_admin_felulvizsgalat_utan_inditja_a_rendszer_nem_torol') }}</p><a class="button secondary" href="{{ route('admin.export',$guest) }}">{{ __('workspace.vendegadatok_exportalasa') }}</a><hr><form method="post" action="{{ route('admin.anonymize',$guest) }}">@csrf<p>{{ __('workspace.a_szemelyes_adatok_es_a_megjegyzes_torlodik_a_latogatasok_nevtelen_ossze') }}</p><label>{{ __('workspace.jelenlegi_jelszavad') }}<input type="password" name="password" autocomplete="current-password" required></label><label class="check"><input type="checkbox" name="confirm" value="1" required><span>{{ __('workspace.kerem_a_szemelyes_adatok_vegleges_torleset') }}</span></label><button class="button danger">{{ __('workspace.szemelyes_adatok_torlese') }}</button></form></details>
@endif


@endsection
