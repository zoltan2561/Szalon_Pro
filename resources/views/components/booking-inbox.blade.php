<details class="booking-inbox" data-booking-inbox data-inbox-url="{{ route('admin.inbox.index') }}">
    <summary aria-label="{{ __('workspace.uj_foglalasok_1dd05') }} {{ $bookingInbox['count'] }} {{ __('workspace.olvasatlan') }}" title="{{ __('workspace.uj_foglalasok') }}"><x-icon name="bell" /><span class="booking-inbox-label">{{ __('workspace.uj_foglalasok') }}</span><span class="booking-inbox-count" data-inbox-count @if(!$bookingInbox['count']) hidden @endif>{{ $bookingInbox['count'] > 99 ? '99+' : $bookingInbox['count'] }}</span></summary>
    <div class="booking-inbox-panel" data-inbox-panel>@include('components.booking-inbox-panel')</div>
</details>
