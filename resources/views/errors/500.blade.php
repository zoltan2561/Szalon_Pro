@extends('errors.layout')
@section('code', '500')
@section('title', __('site.atmeneti_hiba_tortent'))
@section('message', __('site.a_kerest_most_nem_tudtuk_befejezni_ha_foglalast_kuldtel_be_ellenorizd_a'))
@section('action')
@if($errorPhone || $errorEmail)<p>@if($errorPhone){{ __('site.telefon') }} <a href="tel:{{ preg_replace('/[^+0-9]/', '', $errorPhone) }}">{{ $errorPhone }}</a>@endif @if($errorEmail)<br>{{ __('site.e_mail') }} <a href="mailto:{{ $errorEmail }}">{{ $errorEmail }}</a>@endif</p>@endif
@endsection
