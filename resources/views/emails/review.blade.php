@extends('emails.layout')
@section('title'){{ __('notifications.subject_review') }}@endsection
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px;line-height:1.25">{{ __('notifications.review_thanks') }}</h1>
<p>{{ __('notifications.review_intro', ['salon' => $salon->name]) }}</p>
<p><a href="{{ $salon->review_url }}" style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold">{{ __('notifications.review_action') }}</a></p>
<p>{{ __('notifications.review_voluntary') }}</p>
<p><a href="{{ $unsubscribeUrl }}">{{ __('notifications.unsubscribe') }}</a></p>
@endsection
