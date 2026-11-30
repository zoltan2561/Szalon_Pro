@extends('layouts.admin')
@section('title', __('workspace.ertesitesek'))
@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">{{ __('workspace.visszaigazolasok_es_emlekeztetok') }}</p>
        <h1>{{ __('workspace.ertesitesek') }}</h1>
        <p class="muted">{{ __('workspace.a_foglalasok_akkor_is_ervenyesek_maradnak_ha_egy_ertesites_nem_jut_el_a') }}</p>
    </div>
</div>

@if(config('mail.default') === 'array')
<div class="notice">{{ __('workspace.helyi_levelproba_aktiv_a_rendszer_nem_kuld_valodi_e_mailt') }}</div>
@endif

<section class="panel"><h2>{{ __('workspace.kuldes_allapota') }}</h2>@foreach(['email' => 'E-mail', 'sms' => 'SMS'] as $channel => $label)<p><strong>{{ $label }}</strong> · {{ $dueCounts[$channel] }} {{ __('workspace.ertesites_var_feldolgozasra_vagy_ellenorzesre') }}</p>@endforeach<details><summary>{{ __('workspace.feldolgozasi_reszletek') }}</summary><h3>{{ __('workspace.idozitett_feldolgozas') }}</h3>@foreach(['email' => 'E-mail', 'sms' => 'SMS'] as $channel => $label)<p>{{ $label }} {{ __('workspace.utolso_futas') }} {{ $lastRuns[$channel]?->setTimezone('Europe/Budapest')->format(__('salon.compact_date_time_format')) ?? __('workspace.meg_nem_ismert') }} {{ __('workspace.budapest') }}</p>@endforeach<p class="muted">{{ __('workspace.az_utolso_futas_nem_kezbesitesi_igazolas_hibanal_ellenorizd_a_kuldesi_na') }}</p></details></section>
@if($salon->featureEnabled('sms') && !$smsConfigured)
<div class="notice">{{ __('workspace.az_sms_modul_be_van_kapcsolva_de_nincs_beallitott_szolgaltato_sms_nem_ke') }}</div>
@endif

<section class="panel">
    <h2>{{ __('workspace.e_mailek') }}</h2>
    @forelse($messages as $message)
    <div class="history-row">
        <div>
            <a href="{{ route('admin.booking', $message->booking_id) }}">{{ $message->booking?->guest?->name ?? __('workspace.foglalas').$message->booking_id }}</a>
            @if($message->booking)<p>{{ $message->booking->starts_at->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }} · {{ $message->booking->service_name }}</p>@endif
            <p>{{ ['confirmation' => __('workspace.visszaigazolas'), 'changed' => __('workspace.modositas'), 'cancelled' => __('workspace.lemondas'), 'reminder' => __('workspace.emlekezteto'), 'new_booking' => __('workspace.uj_foglalas_a_szalonnak_es_a_szakembernek')][$message->kind] ?? $message->kind }} · {{ $message->scheduled_at->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }}</p>
            <small>{{ $message->attempts }} {{ __('workspace.probalkozas') }} @if($message->error_code)· {{ $message->error_code }}@endif</small>
        </div>
        <span class="badge">{{ ['pending' => __('workspace.sorban_all'), 'sending' => __('workspace.kuldes_folyamatban'), 'retry' => __('workspace.ujraprobalkozasra_var'), 'sent' => config('mail.default') === 'array' ? __('workspace.helyi_proba_feldolgozva') : __('workspace.kuldo_atvette'), 'failed' => __('labels.sikertelen'), 'obsolete' => __('workspace.elavult_nem_kuldheto')][$message->status] ?? $message->status }}</span>
        @if(in_array($message->status, ['retry', 'failed'], true))
        <form method="post" action="{{ route('admin.retry', $message) }}">@csrf<button class="button secondary small">{{ __('workspace.ujraprobalkozas') }}</button></form>
        @endif
    </div>
    @empty
    <div class="empty">{{ __('workspace.meg_nincs_e_mail_ertesites') }}</div>
    @endforelse
</section>
{{ $messages->links() }}

<section class="panel">
    <h2>{{ __('workspace.sms_emlekeztetok') }}</h2>
    <p class="muted">{{ __('workspace.az_sms_csak_bekapcsolt_modul_es_beallitott_szolgaltato_eseten_kerul_sorb') }}</p>
    @forelse($smsMessages as $message)
    <div class="history-row">
        <div>
            <a href="{{ route('admin.booking', $message->booking_id) }}">{{ $message->booking?->guest?->name ?? __('workspace.foglalas').$message->booking_id }}</a>
            @if($message->booking)<p>{{ $message->booking->starts_at->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }} · {{ $message->booking->service_name }}</p>@endif
            <p>{{ ['confirmation'=>__('workspace.visszaigazolas'),'changed'=>__('workspace.modositas'),'cancelled'=>__('workspace.lemondas'),'reminder'=>__('workspace.emlekezteto'),'review'=>__('workspace.ertekeleskeres')][$message->kind] ?? $message->kind }} · {{ $message->scheduled_at->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }}</p>
            <small>{{ $message->attempts }} {{ __('workspace.probalkozas') }} @if($message->error_code)· {{ $message->error_code }}@endif</small>
        </div>
        <span class="badge">{{ ['pending' => __('workspace.sorban_all'), 'sending' => __('workspace.kuldes_folyamatban'), 'retry' => __('workspace.ujraprobalkozasra_var'), 'sent' => __('workspace.szolgaltato_atvette'), 'failed' => __('labels.sikertelen'), 'uncertain' => __('workspace.bizonytalan_ellenorzes_szukseges'), 'obsolete' => __('workspace.elavult_nem_kuldheto')][$message->status] ?? $message->status }}</span>
        @if(in_array($message->status, ['retry', 'failed'], true) && $salon->featureEnabled('sms') && $smsConfigured)
        <form method="post" action="{{ route('admin.sms.retry', $message) }}">@csrf<button class="button secondary small">{{ __('workspace.ujraprobalkozas') }}</button></form>
        @endif
    </div>
    @empty
    <div class="empty">{{ __('workspace.meg_nincs_sms_emlekezteto') }}</div>
    @endforelse
</section>
{{ $smsMessages->links() }}
@endsection
