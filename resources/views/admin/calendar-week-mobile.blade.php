<div class="calendar-week-mobile">
    <nav class="calendar-week-days" aria-label="{{ __('workspace.het_napjai') }}">
        @foreach($weekDays as $entry)
            @php
                $weekDate = $entry['weekDay']->toDateString();
            @endphp
            <a data-week-day="{{ $weekDate }}" href="{{ route('admin.calendar', ['date' => $weekDate, 'view' => 'day'] + $calendarFilter) }}" @if($weekDate === $date) aria-current="date" @endif aria-label="{{ $entry['weekDay']->locale(app()->getLocale())->isoFormat(app()->getLocale() === 'hu' ? 'MMMM D., dddd' : 'dddd, D MMMM') }}, {{ $entry['dayBookings']->where('status', '!=', 'cancelled')->count() }} {{ __('workspace.idopont_8d272') }}"><span>{{ $entry['weekDay']->locale(app()->getLocale())->isoFormat('ddd') }}</span><strong>{{ $entry['weekDay']->format('d') }}</strong><small>{{ $entry['dayBookings']->where('status', '!=', 'cancelled')->count() }} {{ __('workspace.db') }}</small></a>
        @endforeach
    </nav>
    @foreach($weekDays as $entry)
        @php
            $weekDate = $entry['weekDay']->toDateString();
            $transition = $entry['weekDay']->offset !== $entry['weekDay']->addDay()->offset;
        @endphp
        <section class="calendar-week-day" data-week-panel="{{ $weekDate }}" @if($weekDate !== $date) hidden @endif aria-labelledby="week-day-{{ $weekDate }}">
            <h3 id="week-day-{{ $weekDate }}">{{ $entry['weekDay']->locale(app()->getLocale())->isoFormat(app()->getLocale() === 'hu' ? 'MMMM D., dddd' : 'dddd, D MMMM') }}</h3>
            @forelse($entry['entries']->sortBy(fn (array $event) => $event['item']->starts_at) as $event)
                @php
                    $item = $event['item'];
                    $localStart = $item->starts_at->max($entry['start'])->setTimezone($salon->timezone);
                    $localEnd = $item->ends_at->min($entry['end'])->setTimezone($salon->timezone);
                    $timeRange = $localStart->format($transition ? 'H:i P' : 'H:i').'–'.$localEnd->format($transition ? 'H:i P' : 'H:i');
                @endphp
                @if($event['type'] === 'booking')
                    <a class="calendar-week-entry {{ $item->status }}" data-visit-state="{{ $item->visitState() }}" href="{{ route('admin.booking', $item) }}"><span class="calendar-week-entry-time">{{ $timeRange }}</span><span class="calendar-week-entry-detail"><strong>{{ $item->guest->name }}</strong><span>{{ $item->service_name }}</span><small>{{ $item->staff->name }}</small><span class="calendar-status {{ $item->status }}" data-visit-state="{{ $item->visitState() }}">{{ $item->visitLabel() }}</span></span></a>
                @else
                    <div class="calendar-week-entry"><strong>{{ $timeRange }} · {{ $event['type'] === 'google' ? __('workspace.google_naptar_foglaltsag') : ($demoViewer ? __('workspace.bemutato_blokkolas') : $item->reason) }}</strong><small>{{ $event['type'] === 'google' ? $item->connection->staff->name : $item->staff->name }}</small></div>
                @endif
            @empty
                <p class="muted">{{ __('workspace.erre_a_napra_nincs_foglalas_vagy_blokkolas') }}</p>
            @endforelse
            @foreach($entry['dayExceptions'] as $exception)<p class="muted">{{ $exception->staff->name }} · {{ $exception->hours ? __('workspace.eltero_munkarend') : __('labels.szabadnap') }}</p>@endforeach
            @if(auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)<a class="button secondary" href="{{ route('admin.create', ['date' => $weekDate] + $calendarFilter) }}">{{ __('workspace.uj_foglalas_erre_a_napra') }}</a>@endif
        </section>
    @endforeach
</div>
