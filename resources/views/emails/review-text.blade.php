{!! $salon->name !!}
{{ __('notifications.review_thanks') }}

{!! __('notifications.review_intro', ['salon' => $salon->name]) !!}

{{ __('notifications.review_action') }}: {!! $salon->review_url !!}
{{ __('notifications.review_voluntary') }}

{{ __('notifications.unsubscribe') }}: {!! $unsubscribeUrl !!}
{!! implode(' · ', array_filter([$salon->name, $salon->address, $salon->email])) !!}
