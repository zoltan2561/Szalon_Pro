@extends('errors.layout')
@section('code', '429')
@section('title', __('site.tul_sok_keres_erkezett'))
@php
    $retryAfter = max(1, (int) (($exception ?? null)?->getHeaders()['Retry-After'] ?? 60));
    $message = $retryAfter > 60 ? __('salon.retry_minutes', ['count' => (int) ceil($retryAfter / 60)]) : __('salon.retry_seconds', ['count' => $retryAfter]);
    [$returnRoute, $returnLabel] = match (true) {
        request()->is('belepes') => ['login', __('site.vissza_a_belepeshez')],
        request()->is('elfelejtett-jelszo', 'uj-jelszo*') => ['password.request', __('site.vissza_a_jelszokero_urlapra')],
        default => ['booking.form', __('site.vissza_a_foglalasi_urlapra')],
    };
@endphp
@section('message', $message)
@section('action')
<p><a href="{{ route($returnRoute) }}">{{ $returnLabel }}</a></p>
@endsection
