@extends('layouts.admin')
@section('title', __('workspace.fiok'))
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.szemelyes_hozzaferes') }}</p><h1>{{ __('workspace.fiok') }}</h1><p class="muted">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p></div></div>
<section class="panel"><h2>{{ __('workspace.jelszo_modositasa') }}</h2><p>{{ __('workspace.valassz_legalabb_12_karakteres_jelszot_a_modositas_utan_minden_eszkozon') }}</p>
<form method="post" action="{{ route('admin.account.password') }}">@csrf
<label>{{ __('workspace.jelenlegi_jelszo') }}<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>{{ __('workspace.uj_jelszo') }}<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="200" required></label>
<label>{{ __('workspace.uj_jelszo_ismet') }}<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="200" required></label>
<button class="button">{{ __('workspace.jelszo_modositasa') }}</button></form></section>
@endsection
