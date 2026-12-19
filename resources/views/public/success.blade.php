@extends('layouts.public')
@section('title',__('booking.booking_confirmed'))
@section('content')
<section class="wrap narrow success-page">
    <span class="success-symbol" aria-hidden="true"><x-icon name="check" /></span>
    <p class="eyebrow">{{ __('booking.youre_in_the_calendar') }}</p>
    <h1>{{ __('booking.we_look_forward_to_seeing_you') }}</h1>
    <p>{{ __('booking.your_booking_has_been_saved') }}
        @if($confirmationChannel === 'email')
            {{ __('booking.your_confirmation_email_will_arrive_soon') }}
        @elseif($confirmationChannel === 'sms')
            {{ __('booking.your_confirmation_text_will_arrive_soon') }}
        @else
            {{ __('booking.automatic_confirmation_is_unavailable_save_the_private_link_below') }}
        @endif
    </p>
    <div class="panel">
        <h2>{{ $booking->service_name }}</h2>
        <p>{{ $booking->starts_at->setTimezone($salon->timezone)->translatedFormat(__('booking.short_datetime')) }} · {{ $booking->duration_minutes }} {{ __('booking.min') }}</p>
        <p>{{ $booking->staff->name }} · {{ $salon->address }}</p>
        <strong>@include('components.price', ['amount'=>$booking->price, 'kind'=>$booking->price_kind]){{ $booking->price_kind==='indicative' ? __('booking.estimated_price_suffix_lower'):'' }}</strong>
    </div>
    <div class="panel" data-booking-link-save>
        <h2>{{ __('booking.save_your_booking_link') }}</h2>
        <p>{{ __('booking.use_this_private_link_to_change_or_cancel_your') }}</p>
        <p><button type="button" class="button" data-copy-booking-link aria-describedby="booking-link-status" hidden>{{ __('booking.copy_booking_link') }}</button></p>
        <p><a class="button secondary" href="{{ route('booking.manage', $booking->manage_token) }}" data-booking-management-link>{{ __('booking.manage_my_booking') }}</a></p>
        <p id="booking-link-status" class="muted" role="status" aria-live="polite">{{ __('booking.you_can_also_open_the_booking_page_and_bookmark') }}</p>
        <div data-booking-link-fallback hidden><label>{{ __('booking.your_private_booking_link') }}<input type="text" value="{{ route('booking.manage', $booking->manage_token) }}" readonly autocomplete="off" spellcheck="false" data-booking-link-value></label></div>
    </div>
    @include('components.calendar-actions', ['calendarUrl' => route('booking.calendar', $booking->manage_token)])
    @include('components.series-summary')
    @if($salon->demo)
        @php($bookingDay = $booking->starts_at->setTimezone($salon->timezone)->toDateString())
        <div class="panel" data-demo-follow><p class="eyebrow">{{ __('booking.demo_sample_booking') }}</p><h2>{{ __('booking.the_owners_view') }}</h2><p>{{ __('booking.demo_owner_follow') }}</p>@if($demoAccessAvailable)@include('components.demo-entry', ['label' => __('booking.view_the_owner_dashboard'), 'secondary' => false, 'destination' => 'admin.calendar', 'destinationDate' => $bookingDay])@else<a class="button" href="{{ route('admin.calendar', ['date' => $bookingDay]) }}">{{ __('booking.view_the_owner_dashboard') }}</a>@endif</div>
        <div class="panel" data-demo-order><h2>{{ __('booking.demo_order') }}</h2><p>{{ __('booking.demo_order_detail') }}</p><a class="button secondary" href="{{ app(\App\Services\DemoJourney::class)->contact('success') }}">{{ __('hub.pricing.order') }} <x-icon name="arrow-right" /></a></div>
    @endif
    <a class="button{{ $salon->demo ? ' secondary' : '' }}" href="{{ $demoGuestHomeUrl }}">{{ __('booking.back_to_the_salon_website') }}</a>
</section>
@endsection
