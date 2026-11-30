@extends('emails.layout')
@section('title', 'Foglalási értesítés')
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px">{{ ['confirmation'=>'A foglalásod visszaigazolva','changed'=>'Az időpontod módosult','cancelled'=>(($guestCancelled ?? false) ? 'Lemondtad a foglalásodat' : 'A foglalásodat lemondtuk'),'reminder'=>'Hamarosan találkozunk'][$kind] }}</h1><p>Kedves {{ $booking->guest->name }}!</p>
<p><strong>{{ $booking->service_name }}</strong><br>{{ $booking->starts_at->setTimezone($salon->timezone)->format('Y. m. d. H:i') }} ({{ $salon->timezone === 'Europe/Budapest' ? 'magyar idő' : $salon->timezone }})<br>{{ $booking->staff->name }} · {{ $booking->duration_minutes }} perc<br>{{ $salon->address }}<br>@include('components.price', ['amount'=>$booking->price, 'kind'=>$booking->price_kind]){{ $booking->price_kind==='indicative' ? ' · tájékoztató ár':'' }}</p>@if($booking->status==='confirmed')<p><a style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold" href="{{ route('booking.manage',$booking->manage_token) }}">Foglalás kezelése</a></p>
<p>A link bizalmas, és {{ $booking->token_expires_at->setTimezone($salon->timezone)->format('Y. m. d.') }} napjáig érvényes. A megnyitás önmagában nem módosít foglalást.</p>
@endif
<p><a href="{{ route('booking.calendar', $booking->manage_token) }}">Időpont mentése Apple / Outlook naptárba</a>@if($booking->status === 'confirmed') · <a href="{{ app(\App\Services\BookingCalendar::class)->googleUrl($booking) }}">Google Naptár</a>@endif</p>
<p><a href="{{ route('booking.rebook.form', $booking->manage_token) }}">Új időpontot foglalok ↗</a></p>
<p>Ez a bizalmas hivatkozás a korábbi vendégkártyádat használja, és {{ $booking->token_expires_at->setTimezone($salon->timezone)->format('Y. m. d.') }} napjáig érvényes.</p>
@if($kind!=='cancelled')<p style="white-space:pre-line">{{ $salon->terms }}</p>@endif
@endsection
