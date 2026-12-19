@extends('layouts.public')
@section('title', $brand['content']['booking_title'])
@section('content')
@php($contactMode = $salon->featureEnabled('phone_booking') ? $salon->contact_mode : 'email')
@php($referralSource = $salon->featureEnabled('sharing') && in_array(request('utm_source', old('referral_source')), \App\Services\BookingLinks::Sources, true) ? request('utm_source', old('referral_source')) : null)
@php($effect = $salon->demo && $brand['theme'] === 'nails' && in_array(request('effect'), ['chrome', 'aura', 'jelly', 'champagne'], true) ? request('effect') : null)
<div class="booking-wrap wrap">
    <p class="eyebrow">{{ $brand['content']['booking_eyebrow'] }}</p>
    <h1 class="page-title">{{ $brand['content']['booking_heading'] }}</h1>
    <ol class="steps booking-steps" data-booking-steps aria-label="{{ __('booking.booking_steps') }}"><li><a href="#booking-service" data-booking-step="1" aria-current="step"><span class="step-number">1</span><span>{{ __('booking.service') }}</span></a></li><li><a href="#booking-slots" data-booking-step="2"><span class="step-number">2</span><span>{{ __('booking.time') }}</span></a></li><li><a href="#booking-guest" data-booking-step="3"><span class="step-number">3</span><span>{{ __('booking.your_details') }}</span></a></li></ol>
    @if($salon->demo)<div class="notice demo-booking-notice">{{ __('booking.this_is_a_demo_you_can_try_booking_but') }}</div>@endif
    @if(!$ready || !$salon->published)
        <div class="notice">{{ !$salon->demo && !$salon->phone && !$salon->email && !$salon->address ? __('booking.online_booking_will_open_soon') : __('booking.online_booking_is_not_available_yet_please_contact_the') }}</div>
    @else
        @if($date < now($salon->timezone)->toDateString())
            <div class="notice">{{ __('booking.this_date_has_passed_choose_today_or_a_later') }} <a href="{{ route('booking.form', array_filter(['service_id' => $service?->id, 'staff_id' => $staffId, 'utm_source' => $referralSource])) }}">{{ __('booking.find_the_next_available_day') }}</a></div>
        @elseif($date > now($salon->timezone)->addDays($salon->horizon_days)->toDateString())
            <div class="notice">{{ __('booking.horizon', ['days' => $salon->horizon_days, 'date' => now($salon->timezone)->addDays($salon->horizon_days)->format(__('booking.short_date'))]) }} <a href="{{ route('booking.form', array_filter(['service_id' => $service?->id, 'staff_id' => $staffId])) }}">{{ __('booking.find_an_available_day') }}</a></div>
        @endif
        <div class="booking-grid">
            <form id="booking-service" data-availability-filter method="get" action="{{ $rebookToken ? route('booking.rebook.form', $rebookToken) : route('booking.form') }}" class="panel filter-form">
                @if($effect)<input type="hidden" name="effect" value="{{ $effect }}"><p class="booking-effect">{{ __('showroom.palette') }} · {{ __('showroom.'.$effect) }}</p>@endif
                <input type="hidden" name="custom_services" value="1">
                <p class="eyebrow">{{ __('booking.01_choose') }}</p>
                @if($referralSource)<input type="hidden" name="utm_source" value="{{ $referralSource }}">@endif
                <h2>{{ __('booking.which_service_would_you_like') }}</h2>
                <label>{{ __('booking.service') }}
                    <select name="service_id" required>
                        @foreach($services as $item)<option value="{{ $item->id }}" @selected($service?->id === $item->id)>{{ $item->name }} · {{ $item->duration_minutes }} {{ __('booking.min') }}</option>@endforeach
                    </select>
                </label>
                @if($salon->demo || $salon->published)
                @if($services->count() > 5)
                <label data-service-category hidden>{{ __('workspace.kategoria') }}
                    <select><option value="">{{ __('workspace.szolgaltatasok') }}</option>
                        @foreach($services->pluck('category')->unique() as $category)<option>{{ $category }}</option>@endforeach
                    </select>
                </label>
                @endif
                <div class="service-choices" hidden>
                    @foreach($services as $item)
                        <button type="button" data-category="{{ $item->category }}" data-service-choice="{{ $item->id }}" aria-pressed="{{ $service?->id === $item->id ? 'true' : 'false' }}">
                            @if($salon->demo)
                            @if($brand['theme'] === 'salon' && !in_array($item->name, ['Női hajvágás', 'Hajfestés'], true))
                                <span class="service-mark" aria-hidden="true">{{ Str::upper(Str::substr($item->name, 0, 1)) }}</span>
                            @else
                            @include('components.showroom-photo', ['theme' => $brand['theme'], 'photo' => 'service-'.($brand['theme'] === 'salon' ? ($item->name === 'Hajfestés' ? 2 : 1) : $loop->index % 3 + 1), 'sizes' => '(min-width: 768px) 96px, 80px'])
                            @endif
                            @endif
                            <span class="service-card-copy"><strong>{{ $item->name }}</strong><small>{{ Str::limit($item->description, 70) }}</small><span>{{ $item->duration_minutes }} {{ __('booking.min') }} · <x-price :amount="$item->price" :kind="$item->price_kind" /></span></span></button>
                    @endforeach
                </div>
                @endif
                @include('components.service-extras')
                <div class="booking-service-brief" data-service-brief><x-icon :name="$brand['theme'] === 'nails' ? 'sparkle' : 'scissors'" /><div><strong>{{ $service?->name }}</strong><small>{{ $service?->duration_minutes }} {{ __('booking.min') }}{{ $service?->price_kind === 'indicative' ? __('booking.estimated_price_suffix') : '' }}</small></div><b>@include('components.price', ['amount' => $service?->price ?? 0, 'kind' => $service?->price_kind])</b></div>
                <div class="form-grid">
                    <label>{{ __('booking.specialist') }}
                        <select name="staff_id" data-staff-picker><option value="">{{ __('booking.any_available_specialist') }}</option>
                            @foreach($service?->staff->where('active', true) ?? [] as $person)<option value="{{ $person->id }}" @selected($staffId === $person->id)>{{ $person->name }}</option>@endforeach
                        </select>
                    </label>
                    <label>{{ __('booking.date') }}<input type="date" name="date" value="{{ $date }}" min="{{ now($salon->timezone)->toDateString() }}" max="{{ now($salon->timezone)->addDays($salon->horizon_days)->toDateString() }}" required></label>
                </div>
                <p class="muted" data-availability-status role="status" hidden></p><button class="button secondary">{{ __('booking.show_available_times') }} <x-icon name="arrow-right" /></button>
            </form>
            <aside class="booking-summary panel" aria-label="{{ __('booking.booking_summary') }}">
                <details class="booking-salon-details" open><summary>{{ __('booking.salon_and_booking_terms') }}</summary><div class="booking-salon-copy">
                <span class="eyebrow">{{ __('booking.your_booking') }}</span>
                <h2>{{ $service?->name }}</h2>
                @if($effect)<p>{{ __('showroom.palette') }} · {{ __('showroom.'.$effect) }}</p>@endif
                @if($service?->description && ! ($salon->demo && Str::startsWith($service->description, 'Bemutató szolgáltatás')))<p>{{ $service->description }}</p>@endif
                <div class="summary-price">@include('components.price', ['amount'=>$service?->price ?? 0, 'kind'=>$service?->price_kind])</div>
                <p>{{ $service?->duration_minutes }} {{ __('booking.min') }} @if($service?->price_kind === 'indicative') {{ __('booking.estimated_price') }} @endif</p>
                <hr>
                <strong>{{ $salon->name }}</strong>
                <p>{{ $salon->address }}</p>
                <hr>
                <h3 id="booking-terms">{{ __('booking.if_your_plans_change') }}</h3>
                <p class="preserve">{{ $salon->terms }}</p>
                @if($salon->featureEnabled('no_show_protection'))<p>{{ __('booking.cancel_notice', ['hours' => $salon->cancel_notice_hours]) }} <a href="tel:{{ preg_replace('/[^+0-9]/', '', $salon->phone) }}">{{ $salon->phone }}</a>.</p>@endif
                @unless($salon->demo)<p class="muted">{{ __('booking.we_send_your_confirmation_and_private_booking_link_by') }}</p>@endunless
                </div></details>
            </aside>
            <form method="post" action="{{ $rebookToken ? route('booking.rebook.store', $rebookToken) : route('booking.store') }}" class="panel booking-submit" data-availability-submit data-retry-label="{{ __('booking.check_again') }}">
                @csrf
                <div hidden aria-hidden="true"><label for="booking-website">{{ __('booking.website') }}</label><input id="booking-website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
                <input type="hidden" name="service_id" value="{{ $service?->id }}">
                @if($service)@include('components.selected-service-inputs')@endif
                <input type="hidden" name="request_key" value="{{ $requestKey }}">
                @if($referralSource)<input type="hidden" name="referral_source" value="{{ $referralSource }}">@endif
                <p class="eyebrow">{{ __('booking.02_time') }}</p>
                <h2 id="booking-slots">{{ __('booking.when_would_you_like_to_come_in') }}</h2>
                @if($salon->demo || $salon->published)
                <nav class="booking-day-strip" aria-label="{{ __('booking.date') }}">
                    @foreach($bookingWeek as $dayKey => $count)
                        @php($choice = \Carbon\CarbonImmutable::parse($dayKey, $salon->timezone))
                        <a href="{{ request()->fullUrlWithQuery(['date' => $choice->toDateString()]) }}#booking-slots" @class(['is-empty' => $count < 1]) @if($date === $choice->toDateString()) aria-current="date" @endif><strong>{{ app()->getLocale() === 'hu' ? __('salon.weekdays_short')[$choice->isoWeekday()].' '.$choice->day : $choice->locale(app()->getLocale())->isoFormat('ddd D') }}</strong><small>{{ __('booking.available_count', ['count' => $count]) }}</small></a>
                    @endforeach
                </nav>
                @endif
                <p class="booking-date-label">{{ \Carbon\CarbonImmutable::parse($date, $salon->timezone)->locale(app()->getLocale())->isoFormat(__('booking.long_date')) }}</p>
                <p class="booking-slot-help" @if(!$slots) hidden @endif>{{ __('booking.choose_a_time_then_enter_your_contact_details') }}</p>
                @include('components.slots', ['groupAnyStaff' => ! $staffId, 'showAvailabilityRecovery' => true])
                <div data-booking-guest-fields><hr><div class="booking-selection-card" data-current-selection hidden><x-icon name="calendar-blank" /><div><strong data-selection-slot></strong><small data-selection-date></small></div><button type="button" class="button secondary booking-change-slot" data-change-slot>{{ __('booking.change_time') }}</button></div>
                <p class="eyebrow">{{ __('booking.03_your_details') }}</p>
                <h2 id="booking-guest">{{ __('booking.how_can_we_reach_you') }}</h2>
                @if($rebookingGuest)
                    <p class="muted">{{ __('booking.we_will_use_the_details_from_your_previous_booking') }}</p>
                    <p><strong>{{ $rebookingGuest->name }}</strong><br>{{ $rebookingGuest->email }}{{ $rebookingGuest->phone ? ' · '.$rebookingGuest->phone : '' }}</p>
                    <input type="hidden" name="name" value="{{ $rebookingGuest->name }}"><input type="hidden" name="email" value="{{ $rebookingGuest->email }}"><input type="hidden" name="phone" value="{{ $rebookingGuest->phone }}">
                @else
                    <label>{{ __('booking.your_name') }}<input name="name" autocomplete="name" autocapitalize="words" enterkeyhint="next" maxlength="120" value="{{ old('name') }}" required></label>
                    <div class="form-grid">
                        <label>{{ __('booking.email_address') }} @if($contactMode === 'phone')<span class="muted">{{ __('booking.optional') }}</span>@endif<input type="email" inputmode="email" name="email" autocomplete="email" autocapitalize="none" spellcheck="false" enterkeyhint="next" value="{{ old('email') }}" @required($contactMode !== 'phone')></label>
                        <label>{{ __('booking.phone_number') }} @if($contactMode === 'email')<span class="muted">{{ __('booking.optional') }}</span>@endif<input type="tel" inputmode="tel" name="phone" autocomplete="tel" enterkeyhint="next" value="{{ old('phone') }}" maxlength="40" @required($contactMode !== 'email')></label>
                    </div>
                @endif
                @if($smsReady && (!$rebookingGuest || $rebookingGuest->phone))<label class="check"><input type="checkbox" name="sms_opt_in" value="1" @checked(old('sms_opt_in'))><span>{{ __('booking.send_me_a_text_reminder_at_this_number') }}</span></label>@endif
                @if($salon->featureEnabled('reviews'))<label class="check"><input type="checkbox" name="review_opt_in" value="1" @checked(old('review_opt_in'))><span>{{ __('booking.i_would_like_an_email_or_text_inviting_me') }}</span></label>@endif
                <label class="check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))><span>{{ __('booking.i_have_read_the') }} <a href="#booking-terms">{{ __('booking.booking_terms') }}</a> {{ __('booking.and_the') }} <a href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('booking.privacy_notice') }}</a>.</span></label>
                <p class="muted" data-availability-explanation>{{ __('booking.the_specialists_name_appears_next_to_the_time_confirm') }}</p>
                @if($contactMode === 'phone' && $smsReady)<p class="muted">{{ __('booking.if_you_leave_your_email_blank_we_will_text') }}</p>@endif
                @include('components.repeat-booking')
                @include('components.booking-review', ['selectedEffect' => $effect])
                <div class="booking-finalize-group"><p class="selected-slot-note" aria-live="polite" hidden></p><button class="button full booking-finalize" @disabled(!$slots)><span data-booking-save-label>{{ __('booking.confirm_booking') }}</span> <x-icon name="arrow-right" /></button></div>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
