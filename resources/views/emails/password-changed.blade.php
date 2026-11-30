@extends('emails.layout')
@section('title'){{ __('notifications.password_changed') }}@endsection
@section('content')
<h1 style="font-size:26px;line-height:1.25">{{ __('notifications.password_changed') }}</h1>
<p>{{ __('notifications.password_changed_intro') }}</p><p>{{ __('notifications.password_changed_contact') }}</p>
@endsection
