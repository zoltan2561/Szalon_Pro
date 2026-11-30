@if($booking->series_key)
<label>{{ __('booking.which_visits_would_you_like_to_change') }}<select name="repeat_scope"><option value="single">{{ __('booking.this_visit_only') }}</option><option value="following">{{ __('booking.this_visit_and_later_visits_in_the_series') }}</option></select></label>
<p class="muted">{{ __('booking.rescheduling_a_series_shifts_all_later_visits_by_the') }}</p>
@endif
