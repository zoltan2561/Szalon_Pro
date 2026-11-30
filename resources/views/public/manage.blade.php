@extends('layouts.public')
@section('title',__('booking.manage_booking'))
@section('calendar-actions')
    @include('components.calendar-actions', ['calendarUrl' => route('booking.calendar', $token)])
@endsection
@section('content')
<div class="wrap narrow">
    <p class="eyebrow">{{ __('booking.your_appointment') }}</p>
    <h1 class="page-title">{{ __('booking.manage_your_booking') }}</h1>
    <div class="panel">
        <span class="badge {{ $booking->status }}">{{ $booking->label() }}</span>
        <h2>{{ $booking->service_name }}</h2>
        <p>{{ $booking->starts_at->setTimezone($salon->timezone)->translatedFormat(__('booking.short_datetime')) }} · {{ $booking->staff->name }} · {{ $booking->duration_minutes }} {{ __('booking.min') }}</p>
        <p>{{ $salon->address }}</p>
        @if($booking->status !== 'cancelled')<p class="preserve">{{ $salon->terms }}</p>@endif
    </div>
    @if($booking->status==='confirmed' && now()->lt($booking->starts_at->subHours($salon->cancel_notice_hours)))
    <div class="panel">
        <h2>{{ __('booking.would_you_like_another_time') }}</h2>
        <p>{{ __('booking.your_existing_appointment_stays_booked_until_you_confirm_the') }}</p>
        <form method="get" action="{{ route('booking.manage', $token) }}" data-availability-filter>
            <label>{{ __('booking.specialist') }}<select name="staff_id" data-staff-picker><option value="" @selected(!$staffId)>{{ __('booking.any_specialist') }}</option>@foreach($staff as $person)<option value="{{ $person->id }}" @selected($staffId === $person->id)>{{ $person->name }}{{ $person->id === $booking->staff_id ? __('booking.original_specialist') : '' }}</option>@endforeach</select></label>
            <label>{{ __('booking.new_date') }}<input name="date" type="date" min="{{ now($salon->timezone)->toDateString() }}" max="{{ now($salon->timezone)->addDays($salon->horizon_days)->toDateString() }}" value="{{ $date }}" required></label>
            <p class="muted" data-availability-status role="status" hidden></p>
            <button class="button secondary">{{ __('booking.available_times') }}</button>
        </form>
        <form method="post" action="{{ route('booking.update',$token) }}" data-availability-submit>
            @csrf
            <input type="hidden" name="action" value="move">
            <input type="hidden" name="revision" value="{{ $booking->revision }}">
            <div id="booking-slots">@include('components.slots', ['groupAnyStaff' => !$staffId, 'showAvailabilityRecovery' => true])</div>
            @include('components.series-scope')
            <button class="button" @disabled(!$slots)>{{ __('booking.confirm_new_time') }}</button>
        </form>
    </div>
    <form method="post" action="{{ route('booking.update',$token) }}" class="panel">
        @csrf
        <input type="hidden" name="revision" value="{{ $booking->revision }}">
        <input type="hidden" name="action" value="cancel">
        <h2>{{ __('booking.need_to_cancel') }}</h2>
        <p>{{ __('booking.cancelling_makes_this_time_available_to_other_guests') }}</p>
        @include('components.series-scope')
        <button class="button danger" data-confirm-cancel>{{ __('booking.yes_cancel_my_booking') }}</button>
    </form>
@else
<div class="notice">{{ __('booking.you_can_no_longer_change_this_appointment_online_please') }} {{ $salon->phone }}.</div>
@endif
@yield('calendar-actions')
@include('components.series-summary')
<div class="panel"><h2>{{ __('booking.would_you_like_to_book_again') }}</h2><p>{{ __('booking.we_will_use_your_existing_client_profile_this_link') }}</p><a class="button secondary" href="{{ route('booking.rebook.form', $token) }}">{{ __('booking.book_another_appointment') }}</a></div>
</div>
@endsection
