@extends('emails.layout')
@section('title'){{ __('notifications.waitlist') }}!@endsection
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px;line-height:1.25">{{ __('notifications.waitlist') }}!</h1>
<p>{{ __('notifications.greeting', ['name' => $offer->entry->guest->name]) }}</p>
<p><strong>{{ $offer->entry->service->name }}</strong><br>{{ \App\Services\MessageLocale::date($offer->starts_at, $salon) }} ({{ \App\Services\MessageLocale::zone($salon) }}) · {{ $offer->staff->name }}</p>
<p>{{ __('notifications.waitlist_until', ['time' => $offer->expires_at->setTimezone($salon->timezone)->format('H:i')]) }}</p>
<p><a href="{{ \App\Services\MessageLocale::link('waitlist.offer', $offer->manage_token) }}" style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold">{{ __('notifications.view_offer') }}</a></p>
@if($offer->entry->manage_token)<p><a href="{{ \App\Services\MessageLocale::link('waitlist.request', $offer->entry->manage_token) }}">{{ __('notifications.manage_waitlist') }}</a></p>@endif
@endsection
