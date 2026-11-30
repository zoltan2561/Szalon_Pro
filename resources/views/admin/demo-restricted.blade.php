@extends('layouts.admin')
@php($guestFlow = $guestFlow ?? false)
@section('title', $guestFlow ? __('workspace.probald_ki_vendegkent') : __('workspace.a_sajat_szalonodban_elerheto'))
@section('content')
<section class="panel demo-restricted" aria-labelledby="demo-restricted-title">
    @if($guestFlow)
    <p class="eyebrow">{{ __('workspace.vendegoldal') }}</p>
    <h1 id="demo-restricted-title">{{ __('workspace.a_foglalast_vendegkent_probald_ki') }}</h1>
    <p>{{ $description }} {{ __('workspace.lepj_at_vendegkent_es_a_foglalas_ott_vegigprobalhato') }}</p>
    <form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="booking"><button class="button">{{ __('workspace.vendegkent_probalom_ki') }} <x-icon name="arrow-right" /></button></form>
    <p><a href="{{ route('admin.today') }}">{{ __('workspace.vissza_a_mai_nap_nezetre') }}</a></p>
    @else
    <p class="eyebrow">{{ __('workspace.olvaso_bemutato') }}</p>
    <h1 id="demo-restricted-title">{{ __('workspace.ez_a_resz_a_demoban_csak_bemutato') }}</h1>
    <p>{{ $description }} {{ __('workspace.sajat_szalonnal_elerheto') }}</p>
    <a class="button" href="{{ route('admin.today') }}">{{ __('workspace.vissza_a_mai_nap_nezetre') }} <x-icon name="arrow-right" /></a>
    @endif
</section>
@endsection
