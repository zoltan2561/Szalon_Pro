@extends('emails.layout')
@section('title', 'Új foglalás')
@section('content')
@php($emailBrand = app(\App\Services\Branding::class)->forSalon($salon))
<h1 style="font-size:26px">Új foglalás érkezett</h1><p><strong>{{ $booking->guest->name }}</strong><br>{{ $booking->starts_at->setTimezone($salon->timezone)->locale('hu')->isoFormat('YYYY. MMMM D., dddd HH:mm') }} ({{ $salon->timezone === 'Europe/Budapest' ? 'magyar idő' : $salon->timezone }})<br>{{ $booking->service_name }} · {{ $booking->duration_minutes }} perc<br>Szakember: {{ $booking->staff->name }}</p>
<p><a href="{{ route('admin.booking', $booking) }}" style="display:inline-block;background:{{ $emailBrand['accent'] }};color:{{ $emailBrand['on_accent'] }};padding:12px 20px;text-decoration:none;border-radius:8px;font-weight:bold">Foglalás megnyitása</a></p><p style="font-size:13px;color:#606169">A részletek a munkafelületen, belépés után érhetők el.</p>
@endsection
