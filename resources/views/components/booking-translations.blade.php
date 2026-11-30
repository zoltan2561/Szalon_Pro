@php
    $bookingText = \Illuminate\Support\Arr::only(__('booking'), [
        'all_listed_times_are_available_confirm_to_book_them', 'availability_has_been_updated_choose_a_time', 'available',
        'cancel_this_booking', 'checking_upcoming_visits', 'checking_visits',
        'choose_a_specialist', 'choose_an_available_time', 'choose_an_available_time_before_entering_your_details',
        'choose_an_available_time_first', 'close', 'confirm_visits',
        'could_not_update_available_times_use_the_available_times', 'enter_a_valid_date_to_search_for_available_times', 'looking_for_available_times',
        'save_visits', 'saving_your_booking', 'selected_slot',
        'series_summary', 'series_total', 'single_visit',
        'some_times_are_unavailable_choose_a_different_start_interval', 'specialists', 'specialists_who_provide_your_selected_services',
        'staff_picker', 'the_booking_has_changed_or_can_no_longer_be', 'the_date_has_changed_select_the_new_date',
        'there_are_no_available_times_on_this_date_please', 'too_many_searches_wait_a_moment_then_use_the', 'unavailable',
        'we_couldnt_check_the_visits_try_again_or_choose', 'week_lower', 'weekly',
        'weeks_interval', 'which_specialist_would_you_like', 'your_booking_link_was_copied_keep_it_somewhere_safe',
        'your_browser_could_not_copy_the_link_copy_the',
    ]);
@endphp
<script type="application/json" id="booking-translations">{!! \Illuminate\Support\Js::encode($bookingText) !!}</script>
