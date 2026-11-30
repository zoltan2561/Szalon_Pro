{!! $salon->name !!}
{{ __('notifications.subject_new_booking') }}

{{ __('notifications.guest') }}: {!! $booking->guest->name !!}
{{ __('notifications.when') }}: {{ \App\Services\MessageLocale::date($booking->starts_at, $salon) }} ({{ \App\Services\MessageLocale::zone($salon) }})
{{ __('notifications.service') }}: {!! $booking->service_name !!} · {{ __('notifications.minutes', ['count' => $booking->duration_minutes]) }}
{{ __('notifications.staff') }}: {!! $booking->staff->name !!}
{{ __('notifications.open_booking') }}: {!! route('admin.booking', $booking) !!}
{{ __('notifications.details_login') }}
