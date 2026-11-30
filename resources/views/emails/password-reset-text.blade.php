{!! $salon->name !!}
{{ __('notifications.reset_title') }}

{{ __('notifications.reset_intro', ['minutes' => $expiresMinutes]) }}

{{ __('notifications.reset_action') }}: {!! $resetUrl !!}
{{ __('notifications.reset_ignore') }}

{!! implode(' · ', array_filter([$salon->phone, $salon->email])) !!}
