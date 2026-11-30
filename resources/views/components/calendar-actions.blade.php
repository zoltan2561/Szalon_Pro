<details class="calendar-save">
    <summary>{{ __('booking.add_to_my_calendar') }}</summary>
    <div class="calendar-save-options">
        @if(!in_array($booking->status, ['cancelled', 'no_show'], true))
            <a class="button secondary" href="{{ app(\App\Services\BookingCalendar::class)->googleUrl($booking) }}" target="_blank" rel="noopener noreferrer">{{ __('booking.google_calendar') }}</a>
        @endif
        <a class="button secondary" href="{{ $calendarUrl }}">{{ __('booking.apple_outlook_calendar') }}</a>
        @if($booking->series_key)<a class="button secondary" href="{{ $calendarUrl.'?series=1' }}">{{ __('booking.save_the_entire_series_apple_outlook') }}</a>@endif
    </div>
    <p class="muted">{{ __('booking.you_can_set_a_reminder_in_your_own_calendar') }}</p>
</details>
