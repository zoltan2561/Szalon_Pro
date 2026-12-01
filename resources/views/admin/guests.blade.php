@extends('layouts.admin')
@section('title', __('workspace.vendegeim'))
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.ismeros_arcok_szemelyes_figyelem') }}</p><h1>{{ __('workspace.vendegeim') }}</h1><p class="muted">{{ __('workspace.a_latogatasok_szama_es_ideje_az_elvegzett_foglalasokat_mutatja') }}</p></div></div>
<form method="get" action="{{ route('admin.guests') }}" class="panel" data-live-guests-form>
    <div class="form-grid"><div class="guest-search-field"><label>{{ __('workspace.vendeg_keresese') }}<input name="q" type="search" inputmode="search" data-live-guests value="{{ $search }}" maxlength="120" placeholder="{{ __('workspace.nev_e_mail_vagy_telefon') }}"></label><button type="button" class="text-button guest-search-clear" data-clear-guest-search hidden>{{ __('workspace.kereses_torlese') }}</button></div>
    <label>{{ __('workspace.rendezes') }}<select name="sort" data-guest-sort><option value="name" @selected($sort === 'name')>{{ __('workspace.nev_szerint') }}</option><option value="last_visit" @selected($sort === 'last_visit')>{{ __('workspace.legutobbi_latogatas_szerint') }}</option></select></label></div>
    <button class="button">{{ __('workspace.kereses') }}</button><p class="muted" data-guest-list-status aria-live="polite"></p>
</form>
<section class="panel guest-list-results" data-guest-list aria-label="{{ __('workspace.vendeglista') }}">
    <h2>{{ __('workspace.vendegek') }} {{ $guests->total() }}</h2>
    @if($guests->isNotEmpty())
        <div class="guest-table-wrap"><table class="guest-table"><thead><tr><th scope="col">{{ __('workspace.vendeg') }}</th><th scope="col">{{ __('workspace.telefonszam') }}</th><th scope="col">{{ __('workspace.legutobbi_latogatas') }}</th><th scope="col">{{ __('workspace.latogatasok') }}</th></tr></thead><tbody>
        @foreach($guests as $guest)
            <tr><td data-label="{{ __('labels.vendeg') }}"><a href="{{ route('admin.guest', $guest) }}">{{ $guest->name }}</a>@if($guest->email)<small>{{ $guest->email }}</small>@endif</td><td data-label="{{ __('labels.telefonszam') }}">{{ $guest->phone ?: __('labels.nincs_megadva') }}</td><td data-label="{{ __('labels.legutobbi_latogatas') }}">{{ $guest->last_visit_at ? \Carbon\CarbonImmutable::parse($guest->last_visit_at, 'UTC')->setTimezone($salon->timezone)->format(__('salon.date_time_format')) : __('workspace.meg_nem_volt') }}</td><td data-label="{{ __('labels.latogatasok') }}">{{ $guest->visit_count }}</td></tr>
        @endforeach
        </tbody></table></div>
    @else
        <p class="muted">{{ __('workspace.nincs_talalat_az_uj_vendeg_elso_foglalasaval_automatikusan_letrejon_az_a') }}</p>
    @endif
    @if(!$demoViewer && $guests->total() === 0 && !request()->filled('q') && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings))
        <a class="button secondary" href="{{ route('admin.create') }}">{{ __('workspace.uj_foglalas') }}</a>
    @endif
    {{ $guests->links() }}
</section>
@endsection
