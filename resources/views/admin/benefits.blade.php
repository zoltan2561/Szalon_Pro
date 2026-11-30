@extends('layouts.admin')
@section('title', __('workspace.berletek_es_husegpontok'))
@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">{{ __('workspace.visszatero_vendegek') }}</p>
        <h1>{{ __('workspace.berletek_es_husegpontok') }}</h1>
        <p class="muted">{{ __('workspace.a_szabalyokat_itt_alakithatod_a_modulokat_a_modulok_oldalon_kulon_kapcso') }}</p>
    </div>
    <a class="button secondary" href="{{ route('admin.modules.index') }}">{{ __('workspace.modulok_beallitasa') }}</a>
</div>

<div class="form-grid">
    <section class="panel">
        <p class="eyebrow">{{ __('workspace.berletek') }}</p>
        <h2>{{ $salon->featureEnabled('passes') ? __('labels.bekapcsolva') : __('labels.kikapcsolva') }}</h2>
        <p class="muted">{{ __('workspace.egy_berlet_egy_kivalasztott_szolgaltatashoz_tartozik_a_kiadas_es_a_felha') }}</p>
    </section>
    <section class="panel">
        <p class="eyebrow">{{ __('workspace.husegpontok') }}</p>
        <h2>{{ $salon->featureEnabled('loyalty') ? __('labels.bekapcsolva') : __('labels.kikapcsolva') }}</h2>
        <p class="muted">{{ __('workspace.pontot_csak_az_elvegzett_latogatas_ir_jova_a_kikapcsolas_a_mar_megszerze') }}</p>
    </section>
</div>

<section class="panel">
    <p class="eyebrow">{{ __('workspace.husegprogram') }}</p>
    <h2>{{ __('workspace.egyszeru_ertheto_szabalyok') }}</h2>
    <form method="post" action="{{ route('admin.benefits.settings') }}">
        @csrf
        <div class="form-grid three">
            <label>{{ __('workspace.alap_pont_elvegzett_latogatas') }}<input type="number" name="loyalty_points_per_visit" min="0" max="100" required value="{{ old('loyalty_points_per_visit', $settings->loyalty_points_per_visit) }}"></label>
            <label>{{ __('workspace.jutalomhoz_szukseges_pont') }}<input type="number" name="loyalty_reward_threshold" min="1" max="1000" required value="{{ old('loyalty_reward_threshold', $settings->loyalty_reward_threshold) }}"></label>
            <label>{{ __('workspace.jutalom_neve') }}<input name="loyalty_reward_label" maxlength="120" required value="{{ old('loyalty_reward_label', $settings->loyalty_reward_label) }}"></label>
        </div>
        <p class="muted">{{ __('workspace.a_jutalom_bevaltasat_a_vendegkartonon_rogzitheted_a_rendszer_nem_modosit') }}</p>
        <button class="button">{{ __('workspace.husegszabaly_mentese') }}</button>
    </form>
</section>

<section class="panel">
    <p class="eyebrow">{{ __('workspace.szolgaltatasonkent') }}</p>
    <h2>{{ __('workspace.eltero_pontszamok') }}</h2>
    <p class="muted">{{ __('workspace.az_ures_mezo_az_alap_pontszamot_hasznalja_a_0_ponttal_kizarhatod_a_szolg') }}</p>
    @foreach($services as $service)
        <form method="post" action="{{ route('admin.benefits.points', $service) }}" class="inline-form">
            @csrf
            <label>{{ $service->name }}<input name="loyalty_points" type="number" min="0" max="100" placeholder="{{ __('workspace.alap') }}" value="{{ $service->loyalty_points }}"></label>
            <button class="button secondary small">{{ __('workspace.pontszam_mentese') }}</button>
        </form>
        @unless($loop->last)<hr>@endunless
    @endforeach
</section>

<section class="panel">
    <p class="eyebrow">{{ __('workspace.berlettipusok') }}</p>
    <h2>{{ __('workspace.ajanlatok_alkalmakban') }}</h2>
    <p class="muted">{{ __('workspace.a_mar_kiadott_berletek_szolgaltatasa_alkalomszama_es_lejarata_a_kesobbi') }}</p>
    @foreach($plans->concat([new \App\Models\PassPlan]) as $plan)
        <details class="panel" @unless($plan->exists) open @endunless>
            <summary>{{ $plan->exists ? $plan->name.' · '.($plan->active ? __('workspace.aktiv') : __('workspace.archivalt')) : __('workspace.uj_berlettipus') }}</summary>
            <form method="post" action="{{ route('admin.benefits.plan', $plan->exists ? $plan : null) }}">
                @csrf
                <div class="form-grid">
                    <label>{{ __('workspace.nev') }}<input name="name" maxlength="120" required value="{{ $plan->name }}"></label>
                    <label>{{ __('workspace.szolgaltatas') }}<select name="service_id" required>
                        @foreach($services as $service)
                            <option value="{{ $service->id }}" @selected($plan->service_id === $service->id)>{{ $service->name }}</option>
                        @endforeach
                    </select></label>
                </div>
                <div class="form-grid">
                    <label>{{ __('workspace.alkalmak_szama') }}<input name="visits_total" type="number" min="2" max="100" required value="{{ $plan->visits_total ?? 5 }}"></label>
                    <label>{{ __('workspace.ervenyesseg_a_kiadastol_napokban_ures_nincs_lejarat') }}<input name="validity_days" type="number" min="1" max="3650" value="{{ $plan->validity_days }}"></label>
                </div>
                <label class="check"><input name="active" type="checkbox" value="1" @checked(!$plan->exists || $plan->active)><span>{{ __('workspace.kiadhato_berlettipus') }}</span></label>
                <button class="button secondary">{{ __('workspace.berlettipus_mentese') }}</button>
            </form>
        </details>
    @endforeach
</section>
@endsection
