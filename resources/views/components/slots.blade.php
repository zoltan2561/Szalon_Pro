@php
    $groupAnyStaff = $groupAnyStaff ?? false;
    $selectedSlot = old('slot', $selectedSlot ?? null);
    $displaySlots = collect($slots);
    if ($groupAnyStaff) {
        $displaySlots = $displaySlots->groupBy('starts_at')->map(function ($group) use ($selectedSlot) {
            return $group->first(fn (array $slot): bool => $selectedSlot === $slot['staff_id'].'|'.$slot['starts_at']) ?? $group->first();
        })->values();
    }
    $ambiguousSlots = $displaySlots
        ->groupBy('label')
        ->filter(fn ($group): bool => $group->pluck('starts_at')->unique()->count() > 1)
        ->keys();
    $groupPeriods = $displaySlots->count() > 12;
    $periods = $groupPeriods ? $displaySlots->groupBy(function (array $slot): string {
        $hour = (int) substr($slot['label'], 0, 2);
        return $hour < 12 ? __('booking.morning') : ($hour < 17 ? __('booking.afternoon') : __('booking.evening'));
    }) : ($displaySlots->isNotEmpty() ? collect(['' => $displaySlots]) : collect());
@endphp
<fieldset class="slots-field"><legend>{{ __('booking.available_times') }}</legend>
@if($showSlotDate ?? false)
<p class="manual-slot-date" data-slot-date><span>{{ __('booking.choose_a_time_for_this_date') }}</span><time datetime="{{ $date }}">{{ \Carbon\CarbonImmutable::parse($date, $salon->timezone)->locale(app()->getLocale())->isoFormat(__('booking.long_date')) }}</time></p>
@endif
<div class="slots{{ $groupPeriods ? ' slots-grouped' : '' }}" data-loading-label="{{ __('booking.looking_for_available_times') }}">
    @forelse($periods as $period => $periodSlots)
        @if($groupPeriods)<details class="slot-period" @if($loop->first || $periodSlots->contains(fn (array $slot): bool => $selectedSlot === $slot['staff_id'].'|'.$slot['starts_at'])) open @endif><summary>{{ $period }} <span>{{ __('booking.times_count', ['count' => $periodSlots->count()]) }}</span></summary><div class="slot-options">@endif
        @foreach($periodSlots as $slot)
        <label class="slot"><input type="radio" name="slot" value="{{ $slot['staff_id'] }}|{{ $slot['starts_at'] }}" required @checked($selectedSlot === $slot['staff_id'].'|'.$slot['starts_at'])><span><strong>{{ $slot['label'] }}</strong><small>{{ $slot['staff_name'] }}@if($ambiguousSlots->contains($slot['label'])) · UTC{{ $slot['offset'] }}@endif</small></span></label>
        @endforeach
        @if($groupPeriods)</div></details>@endif
    @empty
        <div class="empty slot-recovery"><p>{{ __('booking.there_are_no_available_times_on_this_date_please') }}</p>
        @if(!empty($nextAvailableUrl) && !empty($nextAvailable))
            <p><strong>{{ __('booking.next_available') }} {{ \Carbon\CarbonImmutable::parse($nextAvailable['date'], $salon->timezone)->locale(app()->getLocale())->isoFormat(__('booking.day_date')) }} · {{ $nextAvailable['slots'][0]['label'] }}</strong></p>
            <a class="button" href="{{ $nextAvailableUrl }}#booking-slots" data-next-available>{{ __('booking.choose_this_date') }}</a>
        @elseif(!empty($showAvailabilityRecovery))
            <p>{{ __('booking.there_are_no_later_appointments_for_this_selection_try') }}</p>
        @endif
        @if($salon->featureEnabled('waitlist') && !$salon->demo && $salon->phone)
            <a href="tel:{{ preg_replace('/[^+0-9]/', '', $salon->phone) }}">{{ __('booking.call_the_salon_about_the_waitlist') }}</a>
        @endif
        @if($salon->featureEnabled('waitlist') && !request()->is('admin/*'))<a class="button secondary" href="{{ route('waitlist.join', array_filter(['service_id' => $service?->id, 'staff_id' => $staffId ?? null, 'date' => $date ?? null])) }}">{{ __('booking.notify_me_when_a_time_opens_up') }}</a>@endif
        </div>
    @endforelse
</div></fieldset>
