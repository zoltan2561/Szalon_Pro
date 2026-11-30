@extends('layouts.admin')
@section('title',__('workspace.google_naptar'))
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.szakemberenkenti_naptarkapcsolat') }}</p><h1>{{ __('workspace.google_naptar') }}</h1><p class="muted">{{ __('workspace.a_szalonpro_foglalasok_a_kapcsolt_szakember_elsodleges_google_naptaraba') }}</p></div></div>

@unless($configured)<div class="notice error">{{ __('workspace.a_google_kapcsolat_meg_nincs_beallitva_kerd_az_uzemeltetotol_a_bekapcsol') }}</div>@endunless
<div class="notice">{{ __('workspace.a_naptar_otpercenkent_frissul_hibas_vagy_15_percnel_regebbi_kapcsolatnal') }}</div>
<section class="panel"><h2>{{ __('workspace.kapcsolodas_harom_lepesben') }}</h2><ol class="setup-list"><li>{{ __('workspace.valaszd_ki_alabb_a_munkatarsat_es_kattints_a_kapcsolasra') }}</li><li>{{ __('workspace.a_google_oldalan_jelentkezz_be_es_engedelyezd_a_naptar_hasznalatat') }}</li><li>{{ __('workspace.visszateres_utan_ellenorizd_hogy_a_kapcsolat_es_az_elso_beolvasas_sikere') }}</li></ol><p class="muted">{{ __('workspace.a_google_jelszavadat_csak_a_google_bejelentkezesi_oldalan_add_meg') }}</p></section>

@forelse($staff as $person)
@php($connection=$connections->get($person->id))
<section class="panel"><div class="section-heading"><div><p class="eyebrow">{{ $person->title ?: __('labels.szakember') }}</p><h2>{{ $person->name }}</h2></div><span class="badge {{ $connection?->sync_status === 'connected' ? 'completed' : 'cancelled' }}">{{ ['connected'=>__('workspace.kapcsolodva'),'pending'=>__('workspace.elso_szinkronra_var'),'error'=>__('labels.szinkronhiba'),'reconnect'=>__('workspace.uj_engedelyezes_kell')][$connection?->sync_status] ?? __('labels.nincs_kapcsolat') }}</span></div>
@if($connection)
<p>{{ __('workspace.kapcsolt_naptar') }} <strong>{{ $connection->calendar_id }}</strong> {{ __('workspace.beolvasott_foglalt_esemenyek') }} <strong>{{ $connection->busy_events_count }}</strong> {{ __('workspace.utolso_sikeres_beolvasas') }} <strong>{{ $connection->last_imported_at?->setTimezone($salon->timezone)->format(__('salon.date_time_format')) ?? __('workspace.meg_nem_tortent') }}</strong> {{ __('workspace.utolso_foglalaskivitel') }} <strong>{{ $connection->last_exported_at?->setTimezone($salon->timezone)->format(__('salon.date_time_format')) ?? __('workspace.meg_nem_tortent') }}</strong>.</p>
@if($connection->sync_status === 'reconnect')
<p class="notice error">{{ __('workspace.a_google_naptarhoz_adott_engedely_lejart_vagy_visszavontak_az_ujraengede') }}</p>
@elseif($connection->sync_status === 'error')
<p class="notice error">{{ match ($connection->last_error_code) {
    'google_http_403' => __('workspace.a_google_megtagadta_a_hozzaferest_a_naptarhoz'),
    'google_http_429' => __('workspace.a_google_atmenetileg_korlatozza_a_naptar_frissiteset'),
    'google_network_error' => __('workspace.a_google_naptar_jelenleg_nem_erheto_el'),
    'google_credentials_unreadable' => __('workspace.a_mentett_google_engedely_nem_olvashato_engedelyezd_ujra_a_kapcsolatot'),
    default => __('workspace.a_naptar_frissitese_nem_sikerult'),
} }} {{ __('workspace.a_frissites_most_gombbal_ismet_probalkozhatsz') }}</p>
@endif
@if($connection->next_retry_at)
<p>{{ __('workspace.a_kovetkezo_automatikus_probalkozas_legkorabbi_idopontja') }} <strong>{{ $connection->next_retry_at->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }}</strong>.</p>
@endif
<div class="actions"><form method="post" action="{{ route('admin.google.sync',$connection) }}">@csrf<button class="button secondary">{{ __('workspace.frissites_most') }}</button></form>@if($person->active)<form method="post" action="{{ route('admin.google.connect',$person) }}">@csrf<button class="button secondary" @disabled(!$configured)>{{ __('workspace.ujraengedelyezes') }}</button></form>@endif</div>
<details><summary>{{ __('workspace.kapcsolat_bontasa') }}</summary><p>{{ __('workspace.a_kapcsolat_es_a_helyben_tarolt_google_foglaltsag_torlodik_a_rendszer_el') }}</p><form method="post" action="{{ route('admin.google.disconnect',$connection) }}">@csrf<label class="check"><input type="checkbox" name="confirm" value="1" required><span>{{ __('workspace.kerem_a_kapcsolat_bontasat') }}</span></label><label class="check"><input type="checkbox" name="leave_events" value="1"><span>{{ __('workspace.a_google_esemenyeket_ott_hagyom_es_kulon_kezelem_oket') }}</span></label><button class="button danger">{{ __('workspace.kapcsolat_bontasa') }}</button></form></details>
@else
<p class="muted">{{ __('workspace.az_elsodleges_google_naptar_kapcsolhato_valaszd_ki_a_szakember_google_fi') }}</p>@if($person->active)<form method="post" action="{{ route('admin.google.connect',$person) }}">@csrf<button class="button" @disabled(!$configured)>{{ __('workspace.google_naptar_kapcsolasa') }}</button></form>@else<p>{{ __('workspace.a_szakember_archivalt_uj_kapcsolat_nem_indithato') }}</p>@endif
@endif
</section>
@empty
<section class="panel"><p>{{ __('workspace.elobb_vegyel_fel_aktiv_szakembert_a_munkatarsak_oldalon') }}</p><a href="{{ route('admin.staff') }}">{{ __('workspace.munkatarsak') }}</a></section>
@endforelse

<section class="panel"><h2>{{ __('workspace.hogyan_mukodik') }}</h2><p>{{ __('workspace.a_kapcsolatot_a_szakember_a_sajat_fiokjaval_vagy_a_tulajdonos_indithatja') }}</p><p>{{ __('workspace.a_szinkron_otpercenkent_fut_ha_a_szerveren_mukodik_az_idozito_egy_friss') }}</p></section>
@endsection
