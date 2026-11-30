{!! $salon->name !!}
{{ __('authui.welcome') }}

{!! __('notifications.invite_intro', ['salon' => $salon->name]) !!}
{{ __('notifications.salon_address') }}: {!! $salonUrl !!}

{{ __('notifications.invite_action') }}: {!! $inviteUrl !!}
{{ __('notifications.invite_expiry', ['date' => \App\Services\MessageLocale::date($expiresAt, $salon), 'zone' => \App\Services\MessageLocale::zone($salon)]) }}

{{ __('notifications.first_steps') }}
1. {{ __('notifications.first_services') }}
2. {{ __('notifications.first_hours') }}
3. {{ __('notifications.first_brand') }}

{{ __('notifications.contact_team') }}: {!! config('mail.from.address') !!}
