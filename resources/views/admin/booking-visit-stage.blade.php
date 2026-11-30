@if($booking->status === 'confirmed' && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings) && $booking->starts_at->setTimezone($salon->timezone)->isSameDay(now($salon->timezone)))
<section class="panel visit-stage">
    <p class="eyebrow">{{ __('workspace.hol_tart_a_latogatas') }}</p><h2>{{ $booking->visitLabel() }}</h2>
    <form method="post" action="{{ route('admin.booking.update', $booking) }}">@csrf<input type="hidden" name="revision" value="{{ $booking->revision }}">
        <div class="actions">
            @unless($booking->arrived_at)<button class="button secondary" name="action" value="arrive">{{ __('workspace.a_vendeg_megerkezett') }}</button>@endunless
            @unless($booking->started_at)<button class="button" name="action" value="start">{{ __('workspace.munka_inditasa') }}</button>@endunless
        </div>
        @if($booking->started_at)<p class="muted">{{ __('workspace.kezdes') }} {{ $booking->started_at->setTimezone($salon->timezone)->format('H:i') }}{{ __('workspace.amikor_vegeztel_zard_le_a_latogatast_az_elvegezve_gombbal') }}</p>@endif
    </form>
</section>
@endif
