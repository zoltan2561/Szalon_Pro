@extends('emails.layout')
@section('title', 'Tulajdonosi meghívó')
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px;line-height:1.25;margin-top:0">Üdvözlünk a SzalonPRO-ban!</h1>
<p>Elkészült a {{ $salon->name }} saját felülete. A szalon címe <a href="{{ $salonUrl }}" style="overflow-wrap:anywhere">{{ parse_url($salonUrl, PHP_URL_HOST) }}</a>.</p>
<p><a href="{{ $inviteUrl }}" style="display:inline-block;border-radius:8px;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};text-decoration:none;padding:13px 18px">Beállítom a jelszavam</a></p>
<p>A meghívó egyszer használható, és {{ $expiresAt->copy()->timezone('Europe/Budapest')->format('Y. m. d. H:i') }}-ig érvényes (magyar idő).</p>
<h2 style="font-size:19px">Így indíthatod el a foglalásokat</h2>
<ol style="padding-left:22px">
    <li>Add meg a szolgáltatásaidat, áraikat és időtartamukat.</li>
    <li>Állítsd be, ki mikor fogad vendégeket.</li>
    <li>Válaszd ki a szalon színeit, és tölts fel saját képeket.</li>
</ol>
<p>Kérdésed van? A SzalonPRO csapatát itt éred el: <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a>.</p>
@endsection
