@extends('errors.layout')
@section('code', '419')
@section('title', __('site.a_munkamenet_lejart'))
@section('message', __('site.a_biztonsagod_erdekeben_nyisd_meg_ujra_a_foglalasi_oldalt_es_ellenorizd'))
@section('action')<p><a class="button" href="{{ route('booking.form') }}">{{ __('site.vissza_az_idopontfoglalashoz') }}</a></p>@endsection
