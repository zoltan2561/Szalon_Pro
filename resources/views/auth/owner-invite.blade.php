@extends('layouts.public')
@section('title', 'Tulajdonosi meghívó')
@section('content')
<section class="wrap login-wrap">
    <div class="panel">
        <p class="eyebrow">{{ $salon->name }}</p>
        <h1 class="page-title">Üdvözlünk a SzalonPRO-ban!</h1>
        <p>Add meg a neved, és válassz legalább 12 karakteres jelszót. Utána rögtön beállíthatod a szalonodat.</p>
        <form action="{{ route('owner-invite.accept', ['token' => $token]) }}" method="post">
            @csrf
            <label>Neved<input type="text" name="name" autocomplete="name" maxlength="120" value="{{ old('name', $owner->name) }}" required></label>
            <label>Új jelszó<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="200" required></label>
            <label>Új jelszó még egyszer<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="200" required></label>
            <button class="button full">Jelszó mentése és belépés</button>
        </form>
    </div>
</section>
@endsection
