{!! $salon->name !!}
{{ __('notifications.'.($kind === 'cancelled' && ($guestCancelled ?? false) ? 'guest_cancelled' : $kind)) }}

{!! __('notifications.greeting', ['name' => $booking->guest->name]) !!}

{!! $booking->service_name !!}
{{ \App\Services\MessageLocale::date($booking->starts_at, $salon) }} ({{ \App\Services\MessageLocale::zone($salon) }})
{!! $booking->staff->name !!} · {{ __('notifications.minutes', ['count' => $booking->duration_minutes]) }}
{!! $salon->address !!}
@include('components.price', ['amount' => $booking->price, 'kind' => $booking->price_kind])
@if($booking->price_kind === 'indicative'){{ __('notifications.indicative') }}
@endif
@if($booking->status === 'confirmed'){{ __('notifications.manage') }}: {!! \App\Services\MessageLocale::link('booking.manage', $booking->manage_token) !!}
@endif
{{ __('notifications.rebook') }}: {!! \App\Services\MessageLocale::link('booking.rebook.form', $booking->manage_token) !!}
{{ __('notifications.private_link', ['date' => \App\Services\MessageLocale::date($booking->token_expires_at, $salon, false)]) }}
@if($kind !== 'cancelled'){!! $salon->terms !!}@endif
@if($salon->phone || $salon->email){{ __('notifications.questions') }} {!! implode(' · ', array_filter([$salon->phone, $salon->email])) !!}@endif
