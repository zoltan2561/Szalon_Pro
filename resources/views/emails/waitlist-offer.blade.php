@extends('emails.layout')
@section('title', 'Szabad időpontot találtunk')
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px">Szabad időpontot találtunk!</h1><p>Kedves {{ $offer->entry->guest->name }}!</p>
<p><strong>{{ $offer->entry->service->name }}</strong><br>{{ $offer->starts_at->setTimezone($salon->timezone)->format('Y. m. d. H:i') }} ({{ $salon->timezone === 'Europe/Budapest' ? 'magyar idő' : $salon->timezone }}) · {{ $offer->staff->name }}</p>
<p>Az ajánlat {{ $offer->expires_at->setTimezone($salon->timezone)->format('H:i') }}-ig érvényes, amíg az időpont szabad. Megnyitása nem foglal: a részletek oldalon külön erősítheted meg.</p>
<p><a href="{{ route('waitlist.offer', $offer->manage_token) }}" style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold">Megnézem az időpontot</a></p>@if($offer->entry->manage_token)<p><a href="{{ route('waitlist.request', $offer->entry->manage_token) }}">Várólistás kérésem kezelése vagy visszavonása</a></p>@endif
@endsection
