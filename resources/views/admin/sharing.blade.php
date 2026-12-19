@extends('layouts.admin')
@section('title',__('workspace.megosztas'))
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.talaljanak_rad_egyszeruen') }}</p><h1>{{ __('workspace.megosztas') }}</h1><p>{{ __('workspace.a_linket_masold_a_megfelelo_feluletre_a_foglalasnal_a_forrast_is_rogzitj') }}</p></div></div>
<form class="panel" method="get"><div class="form-grid"><label>{{ __('workspace.szolgaltatas') }}<select name="service_id"><option value="">{{ __('workspace.osszes_szolgaltatas') }}</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected(($filters['service_id'] ?? null) === $service->id)>{{ $service->name }}</option>@endforeach</select></label><label>{{ __('workspace.szakember') }}<select name="staff_id"><option value="">{{ __('workspace.barmelyik_szakember') }}</option>@foreach($staff as $person)<option value="{{ $person->id }}" @selected(($filters['staff_id'] ?? null) === $person->id)>{{ $person->name }}</option>@endforeach</select></label></div><button class="button">{{ __('workspace.linkek_frissitese') }}</button></form>
@php
    $sourceLabels = ['google' => __('workspace.google_cegprofil'), 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'qr' => __('labels.nyomtatott_qr'), 'sms' => 'SMS'];
    $embedUrl = route('booking.form', array_filter($filters));
    $embedSnippet = '<a href="'.e($embedUrl).'" target="_blank" rel="noopener noreferrer">'.e(__('launch.embed_label', ['name' => $salon->name])).'</a>';
    $qrUrl = route('admin.sharing.qr', array_filter($filters + ['utm_source' => 'qr']));
@endphp
<link rel="stylesheet" href="{{ asset('owner-sharing.css').'?v='.substr(hash_file('sha256', public_path('owner-sharing.css')), 0, 12) }}">
@foreach($urls as $source => $url)
<section class="panel share-panel" data-share-scope>
    <h2>{{ $sourceLabels[$source] }}</h2>
    <label>{{ __('workspace.foglalasi_link') }}<input id="share-link-{{ $source }}" readonly value="{{ $url }}" aria-label="{{ $source }} {{ __('workspace.foglalasi_link_1ff3a') }}"></label>
    @if($source === 'qr')<img class="share-qr-preview" src="{{ $qrUrl }}" width="160" height="160" alt="{{ __('launch.qr_alt', ['name' => $salon->name]) }}">@endif
    <div class="actions">
        <button type="button" class="button" hidden data-share-copy="#share-link-{{ $source }}" data-success="{{ __('launch.copied') }}" data-manual="{{ __('launch.manual') }}">{{ __('launch.copy') }}</button>
        <a class="button secondary" href="{{ route('admin.sharing.qr', array_filter($filters + ['utm_source' => $source])) }}">{{ __('workspace.qr_letoltese_svg') }}</a>
        @if($source === 'qr')<button type="button" class="button secondary" hidden data-share-print="share-print-sheet" data-opening="{{ __('launch.print_opening') }}" data-failed="{{ __('launch.print_failed') }}">{{ __('launch.print_qr') }}</button>@endif
    </div>
    @if($source === 'qr')<p class="share-hint">{{ __('launch.print_hint') }}</p>@endif
    <p role="status" data-share-status></p>
</section>
@endforeach
<section class="panel share-panel" data-share-scope>
    <h2>{{ __('launch.embed_title') }}</h2>
    <p class="share-hint">{{ __('launch.embed_hint') }}</p>
    <label>{{ __('launch.embed_code') }}<textarea id="share-embed-code" readonly rows="3" spellcheck="false">{{ $embedSnippet }}</textarea></label>
    <div class="actions"><button type="button" class="button" hidden data-share-copy="#share-embed-code" data-success="{{ __('launch.code_copied') }}" data-manual="{{ __('launch.code_manual') }}">{{ __('launch.copy_code') }}</button></div>
    <p role="status" data-share-status></p>
</section>
<div id="share-print-sheet" class="share-print-sheet" hidden>
    <h2>{{ $salon->name }}</h2>
    <p>{{ __('launch.scan_to_book') }}</p>
    <img data-src="{{ $qrUrl }}" alt="{{ __('launch.qr_alt', ['name' => $salon->name]) }}">
    <p class="share-print-url">{{ $urls['qr'] }}</p>
</div>
<section class="panel"><h2>{{ __('workspace.hova_masoljam') }}</h2><p>{{ __('workspace.a_google_cegprofil_szerkeszteseben_keresd_a_foglalasi_link_megadasat_es') }}</p><p>{{ __('workspace.a_qr_kodot_nyomtatas_elott_olvasd_be_valodi_telefonnal_es_ellenorizd_a_c') }}</p></section>
<script defer src="{{ asset('owner-sharing.js').'?v='.substr(hash_file('sha256', public_path('owner-sharing.js')), 0, 12) }}"></script>
@endsection
