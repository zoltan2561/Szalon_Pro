<div class="booking-inbox-heading"><strong>{{ __('workspace.uj_foglalasok') }}</strong><span>{{ $bookingInbox['count'] ? $bookingInbox['count'].' olvasatlan' : __('workspace.minden_jelzest_lattal') }}</span></div>
@if($bookingInbox['items'])
    @if($bookingInbox['count'] > 8)<p class="booking-inbox-hint">{{ __('workspace.a_legutobbi_8_jelzes_lathato') }}</p>@endif
    <ul class="booking-inbox-list">
    @foreach($bookingInbox['items'] as $item)
        <li><form method="post" action="{{ route('admin.inbox.open', $item['id']) }}">@csrf<button type="submit" class="booking-inbox-item{{ $item['unread'] ? ' is-unread' : '' }}"><span class="booking-inbox-item-title"><strong>{{ $item['name'] }}</strong>@if($item['unread'])<small>{{ __('workspace.uj_d3fd8') }}</small>@endif</span><span class="booking-inbox-when">{{ $item['when'] }}</span><span>{{ $item['service'] }} · {{ $item['staff'] }}</span><small>{{ $item['status'] }} {{ __('workspace.foglalas_megnyitasa_80e3b') }}</small></button></form></li>
    @endforeach
    </ul>
    @if($bookingInbox['count'])<form method="post" action="{{ route('admin.inbox.read') }}" class="booking-inbox-read">@csrf<input type="hidden" name="through_id" value="{{ $bookingInbox['through_id'] }}"><button class="text-button" type="submit"><x-icon name="check" /> {{ __('workspace.mindet_lattam') }}</button></form>@endif
@else
    <p class="booking-inbox-empty">{{ __('workspace.meg_nincs_uj_online_foglalas_ha_egy_vendeg_foglal_itt_jelzunk_rola') }}</p>
@endif
<a class="booking-inbox-all" href="{{ route('admin.bookings.index') }}">{{ __('workspace.osszes_foglalas_0914b') }} <x-icon name="arrow-right" /></a>
