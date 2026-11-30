{!! $salon->name !!}
{{ __('notifications.password_changed') }}

{{ __('notifications.password_changed_intro') }}

{{ __('notifications.password_changed_contact') }} {!! implode(' · ', array_filter([$salon->phone, $salon->email])) !!}
