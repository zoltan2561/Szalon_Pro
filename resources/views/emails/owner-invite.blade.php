@extends('emails.layout')
@section('title'){{ __('authui.invite_title') }}@endsection
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px;line-height:1.25">{{ __('authui.welcome') }}</h1>
<p>{{ __('notifications.invite_intro', ['salon' => $salon->name]) }} {{ __('notifications.salon_address') }}: <a href="{{ $salonUrl }}">{{ parse_url($salonUrl, PHP_URL_HOST) }}</a>.</p>
<p><a href="{{ $inviteUrl }}" style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold">{{ __('notifications.invite_action') }}</a></p>
<p>{{ __('notifications.invite_expiry', ['date' => \App\Services\MessageLocale::date($expiresAt, $salon), 'zone' => \App\Services\MessageLocale::zone($salon)]) }}</p>
<h2 style="font-size:19px">{{ __('notifications.first_steps') }}</h2>
<ol style="padding-left:22px"><li>{{ __('notifications.first_services') }}</li><li>{{ __('notifications.first_hours') }}</li><li>{{ __('notifications.first_brand') }}</li></ol>
<p>{{ __('notifications.contact_team') }}: <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a>.</p>
@endsection
