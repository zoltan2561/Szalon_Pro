@extends('emails.layout')
@section('title'){{ __('notifications.reset_action') }}@endsection
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px;line-height:1.25">{{ __('notifications.reset_title') }}</h1>
<p>{{ __('notifications.reset_intro', ['minutes' => $expiresMinutes]) }}</p>
<p><a href="{{ $resetUrl }}" style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold">{{ __('notifications.reset_action') }}</a></p>
<p>{{ __('notifications.reset_ignore') }}</p>
@endsection
