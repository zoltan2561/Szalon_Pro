@extends('layouts.public')
@section('title', __('authui.forgot_title'))
@section('content')<section class="wrap login-wrap"><div class="panel"><p class="eyebrow">{{ __('authui.restore') }}</p><h1 class="page-title">{{ __('authui.forgot') }}</h1><p>{{ __('authui.forgot_intro') }}</p><form action="{{ route('password.email') }}" method="post">@csrf<label>{{ __('authui.email') }}<input name="email" type="email" value="{{ old('email') }}" maxlength="200" autocomplete="username" required></label><button class="button full">{{ __('authui.send_reset') }}</button></form><p class="auth-return"><a href="{{ route('login') }}">{{ __('authui.back') }}</a></p>@include('components.support-contact')</div></section>
@endsection
