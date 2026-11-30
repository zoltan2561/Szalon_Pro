@extends('emails.layout')
@section('title', 'Új jelszó beállítása')
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px">Új jelszót kérhetsz.</h1><p>A munkatársi belépésedhez jelszó-visszaállítást kértek. A következő hivatkozás egyszer használható és {{ $expiresMinutes }} percig érvényes.</p>
<p><a href="{{ $resetUrl }}" style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold">Új jelszó beállítása</a></p>
<p>Ha nem te kérted, nincs teendőd. A jelszavad változatlan marad.</p>
@endsection
