@extends('layouts.admin')
@section('title', __('workspace.foglalasok'))
@section('content')
@php($bookingDays = $bookings->getCollection()->groupBy(fn ($booking) => $booking->starts_at->setTimezone($salon->timezone)->toDateString()))
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.a_szalon_idopontjai') }}</p><h1>{{ __('workspace.foglalasok') }}</h1><p class="muted">{{ __('workspace.kereses_vendeg_telefonszam_nap_vagy_allapot_alapjan') }}</p></div>
@if(auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)<a class="button" href="{{ route('admin.create') }}">{{ __('workspace.uj_foglalas') }}</a>@endif</div>
<nav class="booking-scope-tabs" aria-label="{{ __('workspace.foglalasok_idoszaka') }}">@foreach(['upcoming' => __('workspace.kozelgo'), 'history' => __('workspace.elozmenyek'), 'all' => __('workspace.osszes')] as $key => $label)<a href="{{ route('admin.bookings.index', array_filter(['scope' => $key, 'q' => $search, 'date' => $date, 'status' => $status])) }}" @if($scope === $key) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
<details class="panel booking-filter-panel" data-mobile-disclosure open><summary><span>{{ __('workspace.kereses_es_szurok') }}</span><small>{{ __('workspace.nev_nap_allapot') }}</small><x-icon name="arrow-right" /></summary>
<form data-auto-filter="bookings" method="get" action="{{ route('admin.bookings.index') }}">
    <input type="hidden" name="scope" value="{{ $scope }}">
    <div class="form-grid"><label>{{ __('workspace.vendeg_neve_vagy_telefonszama') }}<input name="q" type="search" inputmode="search" value="{{ $search }}" maxlength="120"></label>
    <label>{{ __('workspace.nap') }}<input type="date" name="date" value="{{ $date }}"></label></div>
    <label>{{ __('workspace.allapot_bd5a1') }}<select name="status"><option value="">{{ __('workspace.minden_allapot') }}</option>@foreach(['confirmed' => __('labels.visszaigazolt'), 'completed' => __('workspace.elvegezve'), 'cancelled' => __('labels.lemondva'), 'no_show' => __('labels.nem_jelent_meg')] as $value => $label)<option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>@endforeach</select></label>
    <div class="actions"><button class="button">{{ __('workspace.kereses') }}</button><a class="button secondary" href="{{ route('admin.bookings.index') }}">{{ __('workspace.szurok_torlese') }}</a></div>
</form></details>
<section class="panel booking-results" data-auto-filter-results><h2>{{ __('workspace.talalatok') }} {{ $bookings->total() }}</h2>
    @forelse($bookingDays as $dayKey => $dayBookings)
        @php($day = \Carbon\CarbonImmutable::parse($dayKey, $salon->timezone))
        <h3 class="booking-day-heading">{{ $day->format(__('salon.date_format')) }} · {{ $day->locale(app()->getLocale())->isoFormat('dddd') }}</h3>
        <ul class="booking-result-list">
        @foreach($dayBookings as $booking)
            <li><a class="booking-result {{ $booking->status }}{{ $booking->arrived_at ? ' arrived' : '' }}" data-visit-state="{{ $booking->visitState() }}" href="{{ route('admin.booking', $booking) }}"><span class="booking-result-time"><strong>{{ $booking->starts_at->setTimezone($salon->timezone)->format('H:i') }}</strong><small>{{ $booking->ends_at->setTimezone($salon->timezone)->format('H:i') }}</small></span><span class="booking-result-main"><strong>{{ $booking->guest->name }}</strong><small>{{ $booking->service_name }} · {{ $booking->staff->name }}</small></span><small class="booking-result-phone">{{ $booking->guest->phone ?: __('workspace.nincs_telefonszam') }}</small><span class="badge {{ $booking->status }}" data-visit-state="{{ $booking->visitState() }}">{{ $booking->visitLabel() }}</span></a>
@if(!$demoViewer && !$booking->arrived_at && $booking->status === 'confirmed' && $booking->starts_at->setTimezone($salon->timezone)->isToday() && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings))
<form method="post" action="{{ route('admin.booking.update', $booking) }}">@csrf<input type="hidden" name="revision" value="{{ $booking->revision }}"><button class="button secondary small" name="action" value="arrive">{{ __('workspace.a_vendeg_megerkezett') }}</button></form>
@endif
</li>
        @endforeach
        </ul>
    @empty
        <p class="muted">{{ __('workspace.nincs_a_keresesnek_megfelelo_foglalas') }}</p>
    @endforelse
    {{ $bookings->links() }}
</section>
@endsection
