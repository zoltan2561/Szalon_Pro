@extends('emails.layout')
@section('title'){{ __('notifications.subject_new_booking') }}@endsection
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px;line-height:1.25">{{ __('notifications.subject_new_booking') }}</h1>
<p><strong>{{ $booking->guest->name }}</strong><br>{{ \App\Services\MessageLocale::date($booking->starts_at, $salon) }} ({{ \App\Services\MessageLocale::zone($salon) }})<br>{{ $booking->service_name }} · {{ __('notifications.minutes', ['count' => $booking->duration_minutes]) }}<br>{{ __('notifications.staff') }}: {{ $booking->staff->name }}</p>
<p><a href="{{ route('admin.booking', $booking) }}" style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold">{{ __('notifications.open_booking') }}</a></p><p>{{ __('notifications.details_login') }}</p>
@endsection
