<details class="repeat-booking" data-repeat-booking data-preview-url="{{ auth()->check() && request()->is('admin/*') ? route('admin.series.preview') : route('booking.series.preview') }}" @if((int) old('repeat_count', 1) > 1) open @endif>
    <summary>{{ __('booking.book_recurring_visits') }}</summary>
    <p class="muted">{{ __('booking.book_more_visits_with_the_same_specialist_we_check') }}</p>
    <div class="form-grid">
        <label>{{ __('booking.how_many_visits_in_total') }}<select name="repeat_count"><option value="1">{{ __('booking.just_this_visit') }}</option>@for($count = 2; $count <= 6; $count++)<option value="{{ $count }}" @selected((int) old('repeat_count', 1) === $count)>{{ __('booking.visits_including_this', ['count' => $count]) }}</option>@endfor</select></label>
        <label>{{ __('booking.how_often') }}<select name="repeat_weeks">@foreach([1,2,3,4,6,8] as $weeks)<option value="{{ $weeks }}" @selected((int) old('repeat_weeks', 4) === $weeks)>{{ $weeks === 1 ? __('booking.weekly') : __('booking.weeks_interval', ['count' => $weeks]) }}</option>@endforeach</select></label>
    </div>
    <p class="muted" data-repeat-status role="status">{{ __('booking.choose_an_available_time_first') }}</p>
    <ol class="repeat-dates" data-repeat-dates></ol>
    <p class="muted" data-repeat-total></p>
    <div class="actions"><button type="button" class="button secondary" data-repeat-retry hidden>{{ __('booking.check_visits_again') }}</button><button type="button" class="button secondary" data-repeat-done>{{ __('booking.done_continue') }}</button></div>
    <noscript><p>{{ __('booking.we_check_all_visits_before_saving_if_any_time') }}</p></noscript>
</details>
<p class="repeat-selection" data-repeat-summary aria-live="polite" hidden></p>
