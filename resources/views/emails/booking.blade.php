@extends('emails.layout')
@section('title'){{ __('notifications.notice_title') }}@endsection
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px;line-height:1.25">{{ __('notifications.'.($kind === 'cancelled' && ($guestCancelled ?? false) ? 'guest_cancelled' : $kind)) }}</h1>
<p>{{ __('notifications.greeting', ['name' => $booking->guest->name]) }}</p>
<p><strong>{{ $booking->service_name }}</strong><br>{{ \App\Services\MessageLocale::date($booking->starts_at, $salon) }} ({{ \App\Services\MessageLocale::zone($salon) }})<br>{{ $booking->staff->name }} · {{ __('notifications.minutes', ['count' => $booking->duration_minutes]) }}<br>{{ $salon->address }}<br>@include('components.price', ['amount' => $booking->price, 'kind' => $booking->price_kind]) @if($booking->price_kind === 'indicative'){{ __('notifications.indicative') }}@endif</p>
@if($booking->status === 'confirmed')
<p><a href="{{ \App\Services\MessageLocale::link('booking.manage', $booking->manage_token) }}" style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold">{{ __('notifications.manage') }}</a></p>
<p>{{ __('notifications.private_link', ['date' => \App\Services\MessageLocale::date($booking->token_expires_at, $salon, false)]) }}</p>
@endif
<p><a href="{{ \App\Services\MessageLocale::link('booking.calendar', $booking->manage_token) }}">{{ __('notifications.calendar') }}</a>@if($booking->status === 'confirmed') · <a href="{{ app(\App\Services\BookingCalendar::class)->googleUrl($booking) }}">{{ __('notifications.google') }}</a>@endif</p>
<p><a href="{{ \App\Services\MessageLocale::link('booking.rebook.form', $booking->manage_token) }}">{{ __('notifications.rebook') }} ↗</a></p>
<p>{{ __('notifications.rebook_note', ['date' => \App\Services\MessageLocale::date($booking->token_expires_at, $salon, false)]) }}</p>
@if($kind !== 'cancelled')<p style="white-space:pre-line">{{ $salon->terms }}</p>@endif
@endsection
