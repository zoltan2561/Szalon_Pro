@extends('layouts.public')
@section('title', __('authui.invite_title'))
@section('content')
<section class="wrap login-wrap">
    <div class="panel">
        <p class="eyebrow">{{ $salon->name }}</p>
        <h1 class="page-title">{{ __('authui.welcome') }}</h1>
        <p>{{ __('authui.welcome_intro') }}</p>
        <form action="{{ route('owner-invite.accept', ['token' => $token]) }}" method="post">
            @csrf
            <label>{{ __('authui.name') }}<input type="text" name="name" autocomplete="name" maxlength="120" value="{{ old('name', $owner->name) }}" required></label>
            <label>{{ __('authui.new_password') }}<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="200" required></label>
            <label>{{ __('authui.repeat') }}<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="200" required></label>
            <button class="button full">{{ __('authui.save_login') }}</button>
        </form>
        @include('components.support-contact')
    </div>
</section>
@endsection
