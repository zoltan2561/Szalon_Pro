@extends('layouts.admin')
@section('title',__('workspace.szolgaltatasok'))
@section('content')<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.amit_a_vendegeid_valaszthatnak') }}</p><h1>{{ __('workspace.szolgaltatasok') }}</h1><p class="muted">{{ __('workspace.az_ar_es_idotartam_valtoztatasa_a_korabbi_foglalasokat_nem_irja_at') }}</p></div></div>
@if($services->isEmpty() && !$salon->demo && !$salon->published)
    <a class="button secondary" href="{{ route('admin.launch.edit', 'services') }}">{{ __('launch.custom_service') }}</a>
@endif
@foreach($services->sortBy('category')->values()->concat([new \App\Models\Service]) as $service)
@if($service->exists && ($loop->first || $lastCategory !== $service->category))<h2>{{ $service->category }}</h2>@endif
@php($lastCategory = $service->category)
<div class="catalog-service-row">
@if($service->exists && !$demoViewer)
<form class="service-switch" method="post" action="{{ route('admin.services.archive', $service) }}">@csrf
<input type="hidden" name="active" value="{{ $service->active ? 0 : 1 }}">
<button type="submit" role="switch" aria-checked="{{ $service->active ? 'true' : 'false' }}" aria-label="{{ $service->name }} · {{ __('workspace.aktiv') }}"><span aria-hidden="true"></span></button>
</form>
@endif
<details class="panel catalog-item"><summary class="catalog-summary">@if($service->exists)<span class="catalog-summary-main"><strong>{{ $service->name }}</strong><small>{{ $service->category }} · {{ $service->duration_minutes }} {{ __('workspace.perc') }}</small></span><span class="catalog-summary-price"><x-price :amount="$service->price" :kind="$service->price_kind" /></span><span class="catalog-status {{ $service->active ? 'is-active' : 'is-archived' }}">{{ $service->active ? __('workspace.aktiv') : __('workspace.archivalt') }}</span>@else<span class="catalog-summary-main"><strong>{{ __('workspace.uj_szolgaltatas') }}</strong><small>{{ __('workspace.nev_idotartam_ar_es_alkalmas_szakemberek_megadasa') }}</small></span>@endif<x-icon name="arrow-right" /></summary><form method="post" action="{{ route('admin.services.save',$service->exists ? $service:null) }}">@csrf<div class="form-grid"><label>{{ __('workspace.megnevezes') }}<input name="name" value="{{ $service->name }}" required maxlength="120"></label><label>{{ __('workspace.kategoria') }}<input name="category" value="{{ $service->category ?? __('workspace.szolgaltatasok') }}" required maxlength="80"></label></div><label>{{ __('workspace.rovid_leiras') }}<textarea name="description" rows="2">{{ $service->description }}</textarea></label><div class="form-grid three"><label>{{ __('workspace.idotartam_perc') }}<input name="duration_minutes" type="number" min="5" max="720" value="{{ $service->duration_minutes ?? 30 }}" required></label><label>{{ __('workspace.ar') }}{{ \App\Services\Money::symbol($salon) }})<input name="price" type="number" min="0" value="{{ $service->price ?? 0 }}" required></label><label>{{ __('workspace.ar_jellege') }}<select name="price_kind">@foreach(['fixed'=>__('workspace.fix_ar'),'from'=>__('workspace.indulo_ar'),'indicative'=>__('workspace.tajekoztato_ar_bb371')] as $key=>$label)<option value="{{ $key }}" @selected($service->price_kind===$key)>{{ $label }}</option>
@endforeach
</select></label></div><div class="form-grid"><label>{{ __('workspace.elokeszulet_perc') }}<input name="buffer_before" type="number" min="0" max="180" value="{{ $service->buffer_before ?? 0 }}" required></label><label>{{ __('workspace.utomunka_perc') }}<input name="buffer_after" type="number" min="0" max="180" value="{{ $service->buffer_after ?? 0 }}" required></label></div><p class="muted">{{ __('workspace.ennyi_idot_tartunk_szabadon_a_szolgaltatas_elott_az_elokeszuletre_illetv') }}</p><fieldset><legend>{{ __('workspace.alkalmas_szakemberek') }}</legend>@foreach($staff as $person)<label class="check"><input type="checkbox" name="staff[]" value="{{ $person->id }}" @checked($service->exists && $service->staff->contains($person->id))><span>{{ $person->name }}</span></label>
@endforeach
</fieldset><label class="check"><input type="checkbox" name="active" value="1" @checked(!$service->exists || $service->active)><span>{{ __('workspace.aktiv_online_foglalhato_szolgaltatas') }}</span></label><button class="button">{{ __('workspace.szolgaltatas_mentese') }}</button></form>
@include('components.catalog-actions', ['item' => $service, 'type' => 'services'])
</details>
</div>
@endforeach


@endsection
