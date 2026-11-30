@extends('errors.layout')
@section('code', '403')
@section('title', __('site.ehhez_nincs_jogosultsagod'))
@section('message', __('site.ez_a_resz_nem_erheto_el_ezzel_a_hozzaferessel_ha_szukseged_van_ra_kerd_a'))
@section('action')
@if(request()->is('admin*') && auth()->check())<p><a class="button" href="{{ route('admin.today') }}">{{ __('site.vissza_a_mai_nap_nezetre') }}</a></p>@endif
@endsection
