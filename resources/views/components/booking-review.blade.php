<section class="booking-review" data-booking-review data-service="{{ $service?->name }}" data-date="{{ \Carbon\CarbonImmutable::parse($date, $salon->timezone)->locale(app()->getLocale())->isoFormat(__('booking.long_date')) }}" data-price="{{ \App\Services\Money::price($service?->price ?? 0, $service?->price_kind === 'from' ? 'from' : null, $salon, false) }}{{ $service?->price_kind === 'indicative' ? __('booking.estimated_price_suffix_lower') : '' }}" data-duration="{{ $service?->duration_minutes }} {{ __('booking.min') }}">
    <h2>{{ __('booking.your_booking_summary') }}</h2>
    <dl>
        @if($selectedEffect ?? null)<div><dt>{{ __('showroom.palette') }}</dt><dd>{{ __('showroom.'.$selectedEffect) }}</dd></div>@endif
        <div><dt>{{ __('booking.service') }}</dt><dd data-review-service>{{ $service?->name }}</dd></div>
        <div><dt>{{ __('booking.date') }}</dt><dd data-review-date>{{ \Carbon\CarbonImmutable::parse($date, $salon->timezone)->locale(app()->getLocale())->isoFormat(__('booking.long_date')) }}</dd></div>
        <div><dt>{{ __('booking.time_and_specialist') }}</dt><dd data-review-slot aria-live="polite">{{ __('booking.choose_an_available_time') }}</dd></div>
        <div><dt>{{ __('booking.duration_and_price') }}</dt><dd><span data-review-duration>{{ $service?->duration_minutes }} {{ __('booking.min') }}</span> · <span data-review-price>{{ \App\Services\Money::price($service?->price ?? 0, $service?->price_kind === 'from' ? 'from' : null, $salon, false) }}{{ $service?->price_kind === 'indicative' ? __('booking.estimated_price_suffix_lower') : '' }}</span></dd></div>
    </dl>
</section>
