@extends('layouts.admin')
@section('title', __('workspace.uj_foglalas_55879'))
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.telefonon_szemelyesen_uzenetben') }}</p><h1>{{ __('workspace.uj_foglalas_55879') }}</h1><p class="muted">{{ __('workspace.szolgaltatas_idopont_vendeg_harom_egyszeru_lepes') }}</p></div></div>
<div class="booking-grid"><div>
    <form method="get" action="{{ route('admin.create') }}#manual-booking-slots" class="panel" data-manual-filters>
        <h2 class="mobile-section-title"><span>1</span> {{ __('workspace.szolgaltatas_es_nap') }}</h2>
        <label>{{ __('workspace.szolgaltatas') }}<select name="service_id" aria-describedby="manual-service-label">@foreach($services as $item)<option value="{{ $item->id }}" @selected($service?->id === $item->id)>{{ $item->name }} · {{ $item->duration_minutes }} {{ __('workspace.perc') }}</option>@endforeach</select><span id="manual-service-label" class="manual-service-label" data-manual-service-label>{{ $service ? $service->name.' · '.$service->duration_minutes.' perc' : __('workspace.nincs_valaszthato_szolgaltatas') }}</span></label>
    @include('components.service-extras')
    <div class="form-grid">
    @if(auth()->user()->role === 'owner')<label>{{ __('workspace.szakember') }}<select name="staff_id" data-staff-picker><option value="">{{ __('workspace.barmelyik_alkalmas_szakember') }}</option>@foreach($service?->staff->where('active', true) ?? [] as $person)<option value="{{ $person->id }}" @selected($staffId === $person->id)>{{ $person->name }}</option>@endforeach</select></label>@endif
        <label>{{ __('workspace.nap') }}<input type="date" name="date" value="{{ $date }}" required></label>
    </div>
    @if(request()->filled('guest_id'))<input type="hidden" name="guest_id" value="{{ request('guest_id') }}">@endif
    @if(request()->filled('waitlist_entry_id'))<input type="hidden" name="waitlist_entry_id" value="{{ request('waitlist_entry_id') }}">@endif
    <div class="actions"><button class="button secondary">{{ __('workspace.szabad_idopontok_mutatasa') }}</button><button class="button" name="nearest" value="1">{{ __('workspace.legkozelebbi_szabad_idopont') }}</button></div><p class="muted" data-nearest-status aria-live="polite"></p></form>

    <form class="panel booking-submit" method="post" action="{{ route('admin.store') }}">@csrf
        <input type="hidden" name="service_id" value="{{ $service?->id }}"><input type="hidden" name="request_key" value="{{ $requestKey }}">
        @if($service)@include('components.selected-service-inputs')@endif
        @if(request()->filled('waitlist_entry_id'))<input type="hidden" name="waitlist_entry_id" value="{{ request('waitlist_entry_id') }}">@endif
        <section id="manual-booking-slots" data-manual-slots aria-labelledby="manual-slots-heading">
        <h2 id="manual-slots-heading" class="mobile-section-title" tabindex="-1"><span>2</span> {{ __('workspace.valassz_idopontot') }}</h2>
        @if($calendarStart && ! $selectedSlot)<p class="notice" data-calendar-slot-unavailable>{{ __('workspace.a_naptarban_kivalasztott_idopont_ehhez_a_szolgaltatashoz_mar_nem_foglalh') }}</p>@endif
        @include('components.slots', ['groupAnyStaff' => ! $staffId, 'selectedSlot' => $selectedSlot, 'showSlotDate' => true])
        </section>
        <section class="manual-guest-fields" data-manual-guest-fields aria-labelledby="manual-booking-guest">
        <h2 id="manual-booking-guest" class="mobile-section-title" tabindex="-1"><span>3</span> {{ __('workspace.ki_erkezik') }}</h2>
        <p class="manual-selection" data-manual-selection aria-live="polite" hidden></p>
        <label>{{ __('workspace.vendeg_keresese_nev_e_mail_vagy_telefonszam_alapjan') }}<input type="search" data-guest-search autocomplete="off" aria-controls="manual-guest-results"></label>
        <div id="manual-guest-results" class="manual-guest-results" data-guest-results hidden></div><p class="muted" data-guest-search-status aria-live="polite"></p>
        <div data-guest-fallback><label>{{ __('workspace.meglevo_vendeg') }}<select id="manual-guest" name="guest_id"><option value="">{{ __('workspace.uj_vendeg_adatait_adom_meg') }}</option>@foreach($guests as $guest)<option value="{{ $guest->id }}" @selected(old('guest_id', request('guest_id')) == $guest->id)>{{ $guest->name }} · {{ $guest->email ?: 'nincs e-mail' }}{{ $guest->phone ? ' · '.$guest->phone : '' }}</option>@endforeach</select></label><p class="muted">{{ __('workspace.meglevo_vendeg_valasztasakor_az_alabbi_ujvendeg_mezoket_hagyd_uresen') }}</p></div>
        <div class="manual-selected-guest" data-selected-guest hidden><strong data-selected-guest-name></strong><button type="button" class="text-button" data-clear-guest>{{ __('workspace.masik_vendeg_uj_vendeg') }}</button></div>
        <div data-new-guest-fields><label>{{ __('workspace.uj_vendeg_neve') }}<input name="name" value="{{ old('name') }}" maxlength="120"></label>
        <details class="manual-contact" @if(old('email') || old('phone')) open @endif><summary>{{ __('workspace.elerhetoseg_megadasa_opcionalis') }}</summary><fieldset><legend>{{ __('workspace.elerhetoseg_nem_kotelezo') }}</legend><div class="form-grid"><label>{{ __('workspace.e_mail_cim') }}<input name="email" type="email" value="{{ old('email') }}" maxlength="200"></label><label>{{ __('workspace.telefonszam') }}<input name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" maxlength="40"></label></div></fieldset></details>
        <p class="muted">{{ __('workspace.telefonos_vagy_betero_vendeghez_eleg_a_nev') }}</p></div>
        @if($smsReady)<label class="check"><input type="checkbox" name="sms_opt_in" value="1" @checked(old('sms_opt_in'))><span>{{ __('workspace.a_vendeg_sms_emlekeztetot_ker_a_megadott_telefonszamra') }}</span></label>@endif
        </section>
        <div data-manual-finalize>@include('components.repeat-booking')@include('components.booking-review')
        <p class="muted">{{ __('workspace.a_mentessel_visszaigazoljuk_az_idopontot_ha_megadtal_elerhetoseget_az_er') }}</p>
        <button type="submit" class="button full" @disabled(!$slots)><span data-booking-save-label>{{ __('workspace.foglalas_mentese') }}</span></button></div>
    </form>
</div><aside class="panel manual-service-summary"><p class="eyebrow">{{ __('workspace.kivalasztott_szolgaltatas') }}</p><h2>{{ $service?->name ?? __('workspace.eloszor_vegyel_fel_szolgaltatast') }}</h2><div class="summary-price">{{ \App\Services\Money::price($service?->price ?? 0, $service?->price_kind === 'from' ? 'from' : null, $salon, false) }}</div><p>{{ $service?->duration_minutes }} {{ __('workspace.perc') }}{{ $service?->price_kind === 'indicative' ? (' '.__('workspace.tajekoztato_ar')) : '' }}</p><p class="muted">{{ __('workspace.az_elokeszuletet_az_utomunkat_a_munkarendet_es_a_blokkolasokat_automatik') }}</p><p class="muted">{{ __('workspace.uj_idopontnal_az_aktualis_arlista_ervenyes_a_korabbi_latogatasok_adatai') }}</p></aside></div>
@endsection
