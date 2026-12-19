@extends('layouts.admin')
@section('title', request()->routeIs('admin.today') ? __('labels.mai_nap') : __('workspace.naptar'))
@section('content')
@if(!$demoViewer && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings))
<dialog id="calendar-create-sheet" aria-label="{{ __('workspace.uj_foglalas') }}" data-create-url="{{ route('admin.create') }}">
<form method="dialog"><button class="button secondary">{{ __('workspace.bezaras') }}</button></form>
<div data-create-body></div>
</dialog>
@endif
@php
    $canManageBookings = auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings;
    $calendarFilter = $selectedStaffId ? ['staff_id' => $selectedStaffId] : [];
    $isTodayPage = request()->routeIs('admin.today');
    $calendarRoute = $isTodayPage ? 'admin.today' : 'admin.calendar';
    $isActualToday = $date === now($salon->timezone)->toDateString();
    $calendarStaff = $calendarStaff ?? collect();
    $previousDate = $day->subDays($week ? 7 : 1)->toDateString();
    $followingDate = $day->addDays($week ? 7 : 1)->toDateString();
    $summaryBookings = $week ? $bookings->filter(fn ($booking) => $booking->starts_at->gte($day->utc())) : $bookings;
    $confirmedBookings = $summaryBookings->where('status', 'confirmed');
    $completedBookings = $summaryBookings->where('status', 'completed');
    $timelinePixelsPerMinute = 2;
    $timelineStartHour = 8;
    $timelineEndHour = 20;

    if (! $week) {
        foreach ($calendarStaff as $person) {
            $workingHours = $exceptions->firstWhere('staff_id', $person->id)?->hours ?? ($person->weekly_hours[$day->dayOfWeekIso] ?? []);
            foreach ($workingHours as $interval) {
                $timelineStartHour = min($timelineStartHour, (int) substr($interval[0], 0, 2));
                $timelineEndHour = max($timelineEndHour, (int) ceil((int) substr($interval[1], 0, 2) + (int) substr($interval[1], 3, 2) / 60));
            }
        }
        foreach ($bookings->concat($blocks)->concat($googleBusy) as $item) {
            $localStart = $item->starts_at->setTimezone($salon->timezone);
            $localEnd = $item->ends_at->setTimezone($salon->timezone);
            $timelineStartHour = min($timelineStartHour, $localStart->isBefore($day) ? 0 : $localStart->hour);
            $timelineEndHour = max($timelineEndHour, $localEnd->greaterThanOrEqualTo($day->addDay()) ? 24 : (int) ceil($localEnd->hour + $localEnd->minute / 60));
        }
    }
    $timelineStartHour = max(0, $timelineStartHour);
    $timelineEndHour = min(24, max($timelineStartHour + 1, $timelineEndHour));
    $timelineStart = $day->setTime($timelineStartHour, 0);
    $timelineEnd = $timelineEndHour === 24 ? $day->addDay() : $day->setTime($timelineEndHour, 0);
    $timelineHeight = $timelineStart->diffInMinutes($timelineEnd) * $timelinePixelsPerMinute;
    $timelineTicks = collect();
    for ($tick = $timelineStart->utc(); $tick->isBefore($timelineEnd); $tick = $tick->addHour()) {
        $timelineTicks->push($tick->setTimezone($salon->timezone));
    }
    $repeatedTickLabels = $timelineTicks->map(fn ($tick) => $tick->format('H:i'))->countBy();
    $nowPosition = $isActualToday ? $timelineStart->diffInMinutes(now($salon->timezone), false) * $timelinePixelsPerMinute : null;
    $nextAgendaBooking = ! $week && $isActualToday && $next && $bookings->contains($next) ? $next : null;
@endphp

<div class="page-heading calendar-page-heading">
    <div>
        <p class="eyebrow">{{ $day->format(__('salon.date_format')) }} · {{ $day->locale(app()->getLocale())->isoFormat('dddd') }}</p>
        <h1>{{ $isTodayPage && $isActualToday ? __('labels.a_mai_nap_menete') : ($week ? __('workspace.heti_naptar') : __('workspace.napi_naptar')) }}</h1>
        <p class="muted">{{ __('workspace.foglalasok_szunetek_es_eltero_munkaido_egy_helyen') }}</p>
    </div>
    <div class="calendar-heading-actions">
        @if(auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)<a class="button" href="{{ route('admin.create', ['date' => $date] + $calendarFilter) }}">{{ __('workspace.uj_foglalas') }}</a>@endif
    </div>
    @if(! $week && (! $isActualToday || $bookings->isNotEmpty()))
    <nav class="calendar-jump" aria-label="{{ __('workspace.gyors_ugras') }}">
        @unless($isActualToday)<a class="calendar-jump-primary" href="{{ route('admin.today', ['view' => 'day'] + $calendarFilter) }}">{{ __('workspace.ugras_a_mai_napra') }}</a>@endunless
        @if($nextAgendaBooking)<a class="calendar-jump-primary" href="#agenda-next">{{ __('workspace.kovetkezo_idopont') }}</a>@endif
        @if($bookings->isNotEmpty())<a href="#calendar-agenda">{{ __('workspace.ugras_az_idopontokhoz') }}</a>@endif
    </nav>
    @endif
</div>

@if($demoViewer && $salon->demo && session()->has('last_booking'))
    @php
        $sampleBooking = $bookings->firstWhere('id', session('last_booking'));
    @endphp
    @if($sampleBooking)
        <aside class="notice" data-demo-calendar-booking>
            <strong>{{ __('booking.demo_sample_booking') }}</strong>
            <a href="{{ route('admin.booking', $sampleBooking) }}">
                {{ $sampleBooking->starts_at->setTimezone($salon->timezone)->format('H:i') }}
                · {{ $sampleBooking->service_name }} · {{ $sampleBooking->staff->name }}
            </a>
        </aside>
    @endif
@endif
<div class="calendar-day-context" data-calendar-day-context>
@if($isTodayPage && ($failed || ($salon->demo && ! $salon->published && auth()->user()->role === 'owner')))
<details class="notice compact-warning"><summary>{{ __('workspace.figyelem') }} {{ (int) ($salon->demo && ! $salon->published && auth()->user()->role === 'owner') + (int) ($failed > 0) }} {{ __('workspace.problema') }}</summary>
@if($salon->demo && ! $salon->published && auth()->user()->role === 'owner')<p>{{ __('workspace.a_nyilvanos_oldal_meg_nincs_kozzeteve') }} <a href="{{ route('admin.settings') }}">{{ __('workspace.indulo_beallitasok') }}</a></p>@endif
@if($failed)<p>{{ $failed }} {{ __('workspace.ertesites_kuldese_figyelmet_igenyel') }} <a href="{{ route('admin.notifications') }}">{{ __('workspace.kuldesi_naplo') }}</a></p>@endif
</details>
@elseif(! $isTodayPage)
@if(! $salon->published && auth()->user()->role === 'owner')<div class="notice">{{ __('workspace.a_nyilvanos_oldal_meg_nincs_kozzeteve') }} <a href="{{ route('admin.settings') }}">{{ __('workspace.indulo_beallitasok') }}</a></div>@endif
@if($failed)<div class="notice error">{{ $failed }} {{ __('workspace.ertesites_kuldese_figyelmet_igenyel') }} <a href="{{ route('admin.notifications') }}">{{ __('workspace.kuldesi_naplo') }}</a></div>@endif
@endif

@if($isTodayPage && $activeBookings->isNotEmpty())
<section class="active-visits" aria-labelledby="active-visits-heading">
    <div class="section-heading"><div><p class="eyebrow">{{ __('workspace.a_mai_nap_menete') }}</p><h2 id="active-visits-heading">{{ __('workspace.aktualis_latogatasok') }}</h2></div><span>{{ $activeBookings->count() }}</span></div>
    <div class="active-visits-list">@foreach($activeBookings as $activeBooking)
        <a class="active-visit" href="{{ route('admin.booking', $activeBooking) }}"><span><strong>{{ $activeBooking->guest->name }}</strong><small>{{ $activeBooking->service_name }} · {{ $activeBooking->staff->name }}</small></span><span><strong>{{ $activeBooking->starts_at->setTimezone($salon->timezone)->format('H:i') }}</strong><small>{{ $activeBooking->arrived_at || $activeBooking->started_at ? $activeBooking->visitLabel() : __('workspace.most_esedekes') }}</small></span></a>
    @endforeach</div>
</section>
@endif

@if($isTodayPage)<div class="today-bento">@endif
@if($isTodayPage && $next)
    @php
        $nextLocal = $next->starts_at->setTimezone($salon->timezone);
        $todayLocal = now($salon->timezone)->toDateString();
        $nextDayLabel = $nextLocal->toDateString() === $todayLocal ? __('labels.ma') : ($nextLocal->toDateString() === now($salon->timezone)->addDay()->toDateString() ? __('labels.holnap') : $nextLocal->format(__('salon.date_format')));
        $nextPhone = preg_replace('/[^+0-9]/', '', (string) $next->guest->phone);
    @endphp
    <section class="next-guest" aria-labelledby="next-guest-heading"><div><p class="eyebrow">{{ __('workspace.kovetkezo_vendeg') }} {{ $nextDayLabel }}</p><h2 id="next-guest-heading">{{ $next->guest->name }}</h2><p>{{ $next->service_name }} · {{ $next->staff->name }}</p><div class="next-guest-actions">
@if(!$demoViewer && !$next->arrived_at && $next->status === 'confirmed' && $nextLocal->isToday() && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings))
<form method="post" action="{{ route('admin.booking.update', $next) }}">@csrf<input type="hidden" name="revision" value="{{ $next->revision }}"><button class="button secondary" name="action" value="arrive">{{ __('workspace.a_vendeg_megerkezett') }}</button></form>
@endif<a href="{{ route('admin.booking', $next) }}">{{ __('workspace.foglalas_megnyitasa') }}</a>@if(!$demoViewer && $nextPhone)<a href="tel:{{ $nextPhone }}" aria-label="{{ $next->guest->name }} {{ __('workspace.hivasa') }}">{{ __('workspace.vendeg_hivasa') }}</a>@endif</div></div><div class="next-time">{{ $nextLocal->format('H:i') }}<small>{{ $nextLocal->format(__('salon.date_format')) }} · <span class="visit-duration">{{ $next->duration_minutes }} {{ __('workspace.perc') }}</span></small></div></section>
@elseif($isTodayPage)
    <section class="next-guest" aria-labelledby="next-guest-heading"><div><p class="eyebrow">{{ __('workspace.a_kovetkezo_vendeg') }}</p><h2 id="next-guest-heading">{{ __('workspace.nincs_kovetkezo_foglalas') }}</h2><p>{{ __('workspace.az_uj_idopontok_itt_jelennek_meg') }}</p>
    <button type="button" class="button secondary" data-copy-booking="{{ route('booking.form') }}" hidden>{{ __('launch.copy') }}</button>
    @if(auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)
        <a href="{{ route('admin.create', ['date' => $date] + $calendarFilter) }}">{{ __('workspace.uj_foglalas') }}</a>
    @endif</div></section>
@endif

@if($isTodayPage)
@include('admin.calendar-summary')
</div>@endif
@if($isTodayPage && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings))
<details class="daily-actions" data-mobile-disclosure open><summary>{{ __('workspace.tovabbi_napi_muveletek') }} <x-icon name="arrow-right" /></summary>
<div class="quick-actions">
<a class="button secondary" href="{{ route('admin.create', ['nearest' => 1] + $calendarFilter) }}">{{ __('workspace.legkozelebbi_szabad_idopont') }}</a>
@if(auth()->user()->role === 'owner')<details class="quick-sheet"><summary class="button secondary">{{ __('workspace.ido_blokkolasa_vagy_szabadsag') }}</summary>
<form method="post" action="{{ route('admin.block') }}">@csrf<h2>{{ __('workspace.idosav_blokkolasa') }}</h2><label>{{ __('workspace.szakember') }}<select name="staff_id">@foreach($calendarStaff->where('active', true) as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select></label><label>{{ __('workspace.ettol') }}<input type="datetime-local" name="starts_at" required></label><label>{{ __('workspace.eddig') }}<input type="datetime-local" name="ends_at" required></label><label>{{ __('workspace.megnevezes') }}<input name="reason" value="{{ __('labels.szunet') }}" required maxlength="120"></label><button class="button">{{ __('workspace.blokkolas_mentese') }}</button></form>
<form method="post" action="{{ route('admin.exception') }}">@csrf<h2>{{ __('workspace.szabadsag') }}</h2><label>{{ __('workspace.szakember') }}<select name="staff_id">@foreach($calendarStaff->where('active', true) as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select></label><label>{{ __('workspace.nap') }}<input type="date" name="date" value="{{ $date }}" required></label><input type="hidden" name="closed" value="1"><button class="button secondary">{{ __('workspace.szabadsag_mentese') }}</button></form></details>@endif
</div>
</details>
@endif
</div>

<div class="calendar-overview">@unless($isTodayPage)
@include('admin.calendar-summary')
@endunless

<section class="panel calendar-workspace" aria-labelledby="calendar-heading">

    @unless($week)
    <nav class="admin-day-strip" aria-label="{{ __('workspace.naptar') }}">
        @for($offset = 0; $offset < 7; $offset++)
            @php
                $choice = $day->startOfWeek(\Carbon\CarbonImmutable::MONDAY)->addDays($offset);
            @endphp
            <a href="{{ route('admin.calendar', ['date'=>$choice->toDateString()] + $calendarFilter) }}" @if(isset($occupiedDays[$choice->toDateString()])) data-occupied @endif @if($choice->isToday()) data-today @endif @if($date === $choice->toDateString()) aria-current="date" @endif>{{ $choice->locale(app()->getLocale())->isoFormat('dd D') }}</a>
        @endfor
    </nav>
    @endunless
    @if(auth()->user()->role === 'owner')
    <nav class="staff-strip" aria-label="{{ __('workspace.munkatars') }}">
        <a href="{{ request()->fullUrlWithoutQuery(['staff_id']) }}">{{ __('labels.minden_szakember') }}</a>
        @foreach($staffOptions as $person)<a href="{{ request()->fullUrlWithQuery(['staff_id' => $person->id]) }}" @if($selectedStaffId === $person->id) aria-current="true" @endif>{{ $person->name }}</a>@endforeach
    </nav>
    @endif
    <details class="today-calendar-tools" data-mobile-disclosure open><summary><span>{{ __('workspace.nezet_es_szurok') }}</span><small>{{ $selectedStaffId ? $staffOptions->firstWhere('id', $selectedStaffId)?->name : __('labels.minden_szakember') }}</small><x-icon name="arrow-right" /></summary>
    <div class="calendar-filter-content">
    <button type="button" class="button secondary sheet-close">{{ __('workspace.bezaras') }}</button>
    @include('admin.calendar-toolbar')
    @include('components.calendar-legend')
    @unless($week)
    <label>{{ __('workspace.allapotok') }}
        <select data-agenda-status>
            <option value="">{{ __('workspace.allapotok') }}</option>
            @foreach(['confirmed', 'completed', 'no_show', 'cancelled'] as $status)
                <option value="{{ $status }}">{{ __ (['confirmed'=>'labels.visszaigazolt','completed'=>'workspace.elvegezve','no_show'=>'labels.nem_jelent_meg','cancelled'=>'labels.lemondva'][$status]) }}</option>
            @endforeach
        </select>
    </label>
    @endunless

    @include('admin.calendar-quick-search')
    </div>
    </details>

    @if($week)
        @include('admin.calendar-week')
    @else
        <div class="calendar-day-layout">
            <div class="calendar-timeline" style="--calendar-hour-height: {{ 60 * $timelinePixelsPerMinute }}px" aria-label="{{ __('workspace.szakemberek_napi_idosavjai') }}">
                @if($calendarStaff->isNotEmpty())
                    <div class="calendar-timeline-scroll" @if($isTodayPage && $isActualToday) data-focus-offset="{{ max(0, $timelineStart->diffInMinutes($confirmedBookings->first(fn ($booking) => $booking->ends_at->isFuture())?->starts_at ?? now(), false) * $timelinePixelsPerMinute - 48) }}" @endif tabindex="0" aria-label="{{ __('workspace.idovonal') }}"><div class="calendar-timeline-inner" style="min-width: {{ 64 + $calendarStaff->count() * 230 }}px">
                        <div class="calendar-timeline-head" style="grid-template-columns: 64px repeat({{ $calendarStaff->count() }}, minmax(0, 1fr))">
                            <span>{{ __('workspace.ido') }}</span>
                            @foreach($calendarStaff as $person)
                                @php
                                    $personException = $exceptions->firstWhere('staff_id', $person->id);
                                @endphp
                                <div><strong>{{ $person->name }}</strong>@if($personException)<small>{{ empty($personException->hours) ? __('workspace.zarva') : __('workspace.eltero_munkarend') }}</small>@endif @if($person->active && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings))<small><a href="{{ route('admin.create', ['date' => $date, 'staff_id' => $person->id]) }}">{{ __('workspace.uj_foglalas_55879') }}</a></small>@endif</div>
                            @endforeach
                        </div>
                        <div class="calendar-timeline-body" style="grid-template-columns: 64px repeat({{ $calendarStaff->count() }}, minmax(0, 1fr)); height: {{ $timelineHeight }}px">
                            <div class="calendar-time-rail">
                                @foreach($timelineTicks as $tick)
                                    <span style="top: {{ $timelineStart->diffInMinutes($tick) * $timelinePixelsPerMinute }}px">{{ $tick->format('H:i') }}@if($repeatedTickLabels[$tick->format('H:i')] > 1)<small style="display: block; font-size: 9px">{{ __('workspace.utc') }}{{ $tick->format('P') }}</small>@endif</span>
                                @endforeach
                            </div>
                            @foreach($calendarStaff as $person)
                                @php
                                    $personException = $exceptions->firstWhere('staff_id', $person->id);
                                @endphp
                                <div class="calendar-timeline-track {{ $personException && empty($personException->hours) ? 'is-closed' : '' }}" @if($person->active && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)) data-calendar-create="{{ route('admin.create', ['date' => $date, 'staff_id' => $person->id]) }}" data-calendar-scale="{{ $timelinePixelsPerMinute }}" data-calendar-start="{{ $timelineStart->utc()->format('Y-m-d\TH:i:sP') }}" title="{{ __('workspace.ures_idosavra_kattintva_uj_foglalas_indithato') }}" @endif>
                                    @foreach($bookings->where('staff_id', $person->id)->where('status', '!=', 'cancelled') as $booking)
                                        @php
                                            $eventStart = $booking->starts_at->setTimezone($salon->timezone);
                                            $eventEnd = $booking->ends_at->setTimezone($salon->timezone);
                                            $eventTop = max(0, $timelineStart->diffInMinutes($eventStart, false) * $timelinePixelsPerMinute);
                                            $eventHeight = max(28, min($timelineHeight - $eventTop, $eventStart->diffInMinutes($eventEnd) * $timelinePixelsPerMinute));
                                        @endphp
                                        <a class="calendar-timeline-event {{ $booking->status }} {{ $booking->arrived_at ? 'arrived' : '' }}" data-visit-state="{{ $booking->visitState() }}" href="{{ route('admin.booking', $booking) }}" style="top: {{ $eventTop }}px; height: {{ $eventHeight }}px" aria-label="{{ $eventStart->format('H:i') }}–{{ $eventEnd->format('H:i') }} {{ $booking->guest->name }}, {{ $booking->service_name }}, {{ $booking->visitLabel() }}"><strong>{{ $eventStart->format('H:i') }} · {{ $booking->guest->name }}</strong>@if($eventHeight >= 70 && $salon->featureEnabled('no_show_protection') && $booking->guest->no_show_count)<small>{{ __('workspace.nem_jelent_meg_b400d') }} {{ $booking->guest->no_show_count }}</small>@endif @if($eventHeight >= 50)<small>{{ $booking->service_name }}</small>@endif @if($eventHeight >= 80)<span class="calendar-event-status">{{ $booking->visitLabel() }}</span>@endif</a>
                                    @endforeach
                                    @foreach($blocks->where('staff_id', $person->id) as $block)
                                        @php
                                            $eventStart = $block->starts_at->setTimezone($salon->timezone)->max($day);
                                            $eventEnd = $block->ends_at->setTimezone($salon->timezone)->min($day->addDay());
                                            $eventTop = max(0, $timelineStart->diffInMinutes($eventStart, false) * $timelinePixelsPerMinute);
                                            $eventHeight = min($timelineHeight - $eventTop, max(22, $eventStart->diffInMinutes($eventEnd) * $timelinePixelsPerMinute));
                                        @endphp
                                        <div class="calendar-timeline-unavailable" style="top: {{ $eventTop }}px; height: {{ $eventHeight }}px" title="{{ $demoViewer ? __('workspace.bemutato_blokkolas') : $block->reason }}"><span>{{ $demoViewer ? __('workspace.bemutato_blokkolas') : $block->reason }}</span></div>
                                    @endforeach
                                    @foreach($googleBusy->filter(fn ($busy) => $busy->connection->staff_id === $person->id) as $busy)
                                        @php
                                            $eventStart = $busy->starts_at->setTimezone($salon->timezone)->max($day);
                                            $eventEnd = $busy->ends_at->setTimezone($salon->timezone)->min($day->addDay());
                                            $eventTop = max(0, $timelineStart->diffInMinutes($eventStart, false) * $timelinePixelsPerMinute);
                                            $eventHeight = min($timelineHeight - $eventTop, max(22, $eventStart->diffInMinutes($eventEnd) * $timelinePixelsPerMinute));
                                        @endphp
                                        <div class="calendar-timeline-unavailable google" style="top: {{ $eventTop }}px; height: {{ $eventHeight }}px" title="{{ __('workspace.google_naptar_foglaltsag') }}"><span>{{ __('workspace.google_foglaltsag') }}</span></div>
                                    @endforeach
                                </div>
                            @endforeach
                            @if($nowPosition !== null && $nowPosition >= 0 && $nowPosition <= $timelineHeight)<div class="calendar-now-line" style="top: {{ $nowPosition }}px"><span>{{ __('workspace.most') }}</span></div>@endif
                        </div>
                    </div></div>
                @else
                    <div class="empty"><h3>{{ __('workspace.meg_nincs_munkatars') }}</h3><p>{{ __('workspace.vegyel_fel_munkatarsat_a_naptar_hasznalatahoz') }}</p></div>
                @endif
            </div>
            <section class="calendar-agenda" id="calendar-agenda" aria-labelledby="agenda-heading">
                <div class="calendar-agenda-heading"><div><p class="eyebrow">{{ __('workspace.reszletes_napi_lista_minden_allapot') }}</p><h2 id="agenda-heading">{{ __('workspace.idopontok') }}</h2></div><span>{{ $bookings->count() }}</span></div>
                <ol class="calendar-agenda-list">
                    @forelse($bookings as $booking)
                        <li><a class="calendar-agenda-item {{ $booking->status }}" @if($nextAgendaBooking?->is($booking)) id="agenda-next" @endif data-visit-state="{{ $booking->visitState() }}" href="{{ route('admin.booking', $booking) }}"><span class="calendar-agenda-time">{{ $booking->starts_at->setTimezone($salon->timezone)->format('H:i') }}<small>{{ $booking->ends_at->setTimezone($salon->timezone)->format('H:i') }}</small></span><span class="calendar-agenda-detail"><strong>{{ $booking->guest->name }}</strong>@if($salon->featureEnabled('no_show_protection') && $booking->guest->no_show_count)<small>{{ __('workspace.nem_jelent_meg_b400d') }} {{ $booking->guest->no_show_count }}</small>@endif<span>{{ $booking->service_name }} · {{ $booking->duration_minutes }} {{ __('workspace.perc') }}</span><small>{{ $booking->staff->name }}</small><span class="calendar-status {{ $booking->status }}" data-visit-state="{{ $booking->visitState() }}">{{ $booking->visitLabel() }}</span></span></a></li>
                    @empty<li class="calendar-agenda-empty"><strong>{{ __('workspace.meg_nincs_foglalas') }}</strong><span>{{ __('workspace.az_uj_idopontok_itt_jelennek_meg') }}</span></li>@endforelse
                </ol>
            </section>
        </div>
    @endif

    @if($blocks->isNotEmpty() || $exceptions->isNotEmpty() || $googleBusy->isNotEmpty())
        <section class="calendar-unavailable" aria-labelledby="calendar-unavailable-heading"><div class="calendar-unavailable-heading"><div><p class="eyebrow">{{ __('workspace.munkaido_es_foglaltsag') }}</p><h3 id="calendar-unavailable-heading">{{ __('workspace.blokkolt_es_eltero_munkaido') }}</h3></div>@if(auth()->user()->role === 'owner')<a href="{{ route('admin.staff') }}">{{ __('workspace.munkarend_modositasa') }}</a>@endif</div>
            <div class="calendar-unavailable-list">
                @foreach($blocks as $block)<div class="calendar-unavailable-item"><strong>{{ $block->starts_at->setTimezone($salon->timezone)->format(__('salon.short_date_time_format')) }}–{{ $block->ends_at->setTimezone($salon->timezone)->format(__('salon.short_date_time_format')) }}</strong><span>{{ $block->staff->name }} · {{ $demoViewer ? __('workspace.bemutato_blokkolas') : $block->reason }}</span>@if($bookings->contains(fn ($booking) => $booking->staff_id === $block->staff_id && $booking->status === 'confirmed' && $booking->busy_from < $block->ends_at && $booking->busy_until > $block->starts_at))<small class="calendar-conflict">{{ __('workspace.atfedo_foglalas_ellenorizd') }}</small>@endif</div>@endforeach
                @foreach($googleBusy as $busy)<div class="calendar-unavailable-item google"><strong>{{ $busy->starts_at->setTimezone($salon->timezone)->format(__('salon.short_date_time_format')) }}–{{ $busy->ends_at->setTimezone($salon->timezone)->format(__('salon.short_date_time_format')) }}</strong><span>{{ $busy->connection->staff->name }} {{ __('workspace.google_naptar_foglaltsag_21c26') }}</span>@if($bookings->contains(fn ($booking) => $booking->staff_id === $busy->connection->staff_id && $booking->status === 'confirmed' && $booking->busy_from < $busy->ends_at && $booking->busy_until > $busy->starts_at))<small class="calendar-conflict">{{ __('workspace.atfedo_foglalas_ellenorizd') }}</small>@endif</div>@endforeach
                @foreach($exceptions as $exception)<div class="calendar-unavailable-item closed"><strong>{{ $exception->date }}</strong><span>{{ $exception->staff->name }} · {{ empty($exception->hours) ? __('workspace.zarva') : __('workspace.eltero_munkarend') }}</span>@foreach($exception->hours as $hours)<small>{{ $hours[0] }}–{{ $hours[1] }}</small>@endforeach</div>@endforeach
            </div>
        </section>
    @endif
    <div class="calendar-foot"><span>{{ $salon->timezone === 'Europe/Budapest' ? __('workspace.magyar_ido') : $salon->timezone }} {{ __('workspace.online_telefonos_es_szemelyes_foglalasok') }}</span>@if($canManageBookings)<a href="{{ route('admin.create', ['date' => $date] + $calendarFilter) }}">{{ __('workspace.szabad_idopontok_keresese') }}</a>@endif</div>
</section>
</div>
@endsection
@section('day-review')
@include('admin.calendar-day-review')
@endsection
