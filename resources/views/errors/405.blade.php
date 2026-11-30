@extends('errors.layout')
@section('code', '405')
@section('title', __('site.ez_a_muvelet_itt_nem_hasznalhato'))
@section('message', __('site.a_megnyitott_hivatkozas_erre_a_modra_nem_ervenyes_terj_vissza_a_kezdolap'))
@section('action')
@if(request()->is('admin*') && auth()->check())<p><a class="button" href="{{ route('admin.today') }}">{{ __('site.vissza_a_mai_nap_nezetre') }}</a></p>@endif
@endsection
