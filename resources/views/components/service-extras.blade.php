@if($services->count() > 1)
<details class="service-extras" data-service-extras @if(request()->filled('extra_service_ids')) open @endif>
    <summary>{{ __('booking.add_another_service') }}</summary>
    <p class="muted">{{ __('booking.we_combine_the_time_and_price_and_show_specialists') }}</p>
    @foreach($services as $extra)
        @if($extra->id !== $service?->id)<label class="check"><input type="checkbox" name="extra_service_ids[]" value="{{ $extra->id }}" @checked(in_array($extra->id, request()->input('extra_service_ids', [])))><span>{{ $extra->name }}<small>{{ $extra->duration_minutes }} {{ __('booking.min_suffix') }} @include('components.price', ['amount' => $extra->price, 'kind' => $extra->price_kind])</small></span></label>@endif
    @endforeach
    <button type="button" class="button secondary" data-extras-done>{{ __('booking.continue_with_this_selection') }}</button>
    @if($service?->relationLoaded('selectedServices') && $service->staff->isEmpty())<p class="notice">{{ __('booking.no_single_specialist_offers_this_combination_remove_a_service') }}</p>@endif
</details>
@endif
