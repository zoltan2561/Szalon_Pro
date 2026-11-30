@extends('layouts.public')
@section('title', __('booking.my_waitlist_request'))
@section('content')
<div class="wrap narrow"><p class="eyebrow">{{ __('booking.your_request') }}</p><h1>{{ $entry->status === 'waiting' ? __('booking.youre_on_the_waitlist') : __('booking.your_request_is_closed') }}</h1><section class="panel"><h2>{{ $entry->service->name }}</h2><p>{{ $entry->staff?->name ?? __('booking.any_qualified_specialist') }}</p><p>{{ $entry->preferred_date?->translatedFormat(__('booking.short_date')) }} – {{ $entry->preferred_until?->translatedFormat(__('booking.short_date')) }}</p>
@if($entry->status === 'waiting')<p>{{ $automatic ? __('booking.we_will_let_you_know_if_a_suitable_time') : __('booking.the_salon_will_contact_you_using_the_details_you') }}</p><form method="post" action="{{ route('waitlist.cancel', $token) }}">@csrf<button class="button secondary">{{ __('booking.withdraw_my_request_and_stop_notifications') }}</button></form>@else<p>{{ $entry->status === 'booked' ? __('booking.you_booked_an_appointment_from_the_waitlist') : __('booking.this_request_is_no_longer_active') }}</p>@endif
</section><a class="button secondary" href="{{ route('booking.form') }}">{{ __('booking.find_another_appointment') }}</a></div>
@endsection
