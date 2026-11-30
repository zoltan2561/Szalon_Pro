@if(($seriesBookings ?? collect())->count() > 1)
<details class="panel series-summary" @if(request()->routeIs('booking.success')) open @endif><summary>{{ __('booking.visits_count', ['count' => $seriesBookings->count()]) }}</summary>
    <ul>@foreach($seriesBookings as $visit)<li><div><strong>{{ $visit->starts_at->setTimezone($salon->timezone)->locale(app()->getLocale())->isoFormat(__('booking.day_datetime')) }}</strong><small>{{ $visit->staff->name }} · {{ $visit->label() }}</small></div>
        @if(request()->is('admin/*'))<a href="{{ route('admin.booking', $visit) }}">{{ __('booking.open') }}</a>@elseif($visit->manage_token)<a href="{{ route('booking.manage', $visit->manage_token) }}">{{ __('booking.manage') }}</a>@endif
    </li>@endforeach</ul>
    @if(request()->is('admin/*') && $booking->status === 'confirmed' && $booking->starts_at->isFuture() && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings))
        <form method="post" action="{{ route('admin.booking.update', $booking) }}">@csrf<input type="hidden" name="action" value="cancel"><input type="hidden" name="revision" value="{{ $booking->revision }}"><input type="hidden" name="repeat_scope" value="following"><button class="button danger" data-confirm-cancel data-confirm-message="{{ __('booking.cancel_this_appointment_and_all_later_confirmed_visits_in') }}">{{ __('booking.cancel_remaining_visits') }}</button></form>
    @endif
</details>
@endif
