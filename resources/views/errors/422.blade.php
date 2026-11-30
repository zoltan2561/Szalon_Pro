@extends('errors.layout')
@section('code', '422')
@section('title', __('site.ezt_a_kerest_nem_tudtuk_ertelmezni'))
@section('message', __('site.a_hivatkozasban_szereplo_adat_peldaul_a_datum_hibas_vagy_elavult_nyisd_m'))
@section('action')
@if(request()->is('admin*') && auth()->check())<p><a class="button" href="{{ route('admin.calendar') }}">{{ __('site.a_mai_napi_naptar_megnyitasa') }}</a></p>@endif
@endsection
