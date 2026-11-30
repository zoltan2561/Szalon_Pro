{!! $salon->name !!}
{{ __('notifications.waitlist') }}!

{!! __('notifications.greeting', ['name' => $offer->entry->guest->name]) !!}
{!! $offer->entry->service->name !!}
{{ \App\Services\MessageLocale::date($offer->starts_at, $salon) }} ({{ \App\Services\MessageLocale::zone($salon) }}) · {!! $offer->staff->name !!}
{{ __('notifications.waitlist_until', ['time' => $offer->expires_at->setTimezone($salon->timezone)->format('H:i')]) }}
{!! \App\Services\MessageLocale::link('waitlist.offer', $offer->manage_token) !!}
@if($offer->entry->manage_token){{ __('notifications.manage_waitlist') }}: {!! \App\Services\MessageLocale::link('waitlist.request', $offer->entry->manage_token) !!}@endif
