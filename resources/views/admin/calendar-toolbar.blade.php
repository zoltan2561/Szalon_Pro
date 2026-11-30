<div class="calendar-toolbar">
    <div class="calendar-toolbar-heading">
        <div><p class="eyebrow">{{ $week ? __('workspace.het_attekintese') : __('salon.day_overview') }}</p><h2 id="calendar-heading">{{ $week ? $day->format(__('salon.date_format')).' – '.$day->addDays(6)->format(__('salon.date_format')) : $day->format(__('salon.date_format')).' · '.$day->locale(app()->getLocale())->isoFormat('dddd') }}</h2></div>
        <nav class="calendar-view-switch" aria-label="{{ __('workspace.naptarnezet') }}"><a class="{{ $week ? '' : 'active' }}" href="{{ route('admin.calendar', ['date' => $date, 'view' => 'day'] + $calendarFilter) }}" @if(! $week) aria-current="page" @endif>{{ __('workspace.napi') }}</a><a class="{{ $week ? 'active' : '' }}" href="{{ route('admin.calendar', ['date' => $date, 'view' => 'week'] + $calendarFilter) }}" @if($week) aria-current="page" @endif>{{ __('workspace.heti') }}</a></nav>
    </div>
    <div class="calendar-controls">
        <nav class="calendar-period-nav" aria-label="{{ __('workspace.idoszak_leptetese') }}"><a href="{{ route('admin.calendar', ['date' => $previousDate, 'view' => $week ? 'week' : 'day'] + $calendarFilter) }}" aria-label="{{ __('workspace.elozo') }} {{ $week ? __('workspace.het') : __('salon.day') }}">←</a><a class="calendar-period-today" href="{{ route('admin.today', ['view' => $week ? 'week' : 'day'] + $calendarFilter) }}">{{ __('workspace.ma') }}</a><a href="{{ route('admin.calendar', ['date' => $followingDate, 'view' => $week ? 'week' : 'day'] + $calendarFilter) }}" aria-label="{{ __('workspace.kovetkezo') }} {{ $week ? __('workspace.het') : __('salon.day') }}">→</a></nav>
        <details class="calendar-filter-panel" data-calendar-filters open>
        <summary><span>{{ __('workspace.datum_es_munkatars') }}</span><small>{{ $selectedStaffId ? $staffOptions->firstWhere('id', $selectedStaffId)?->name : __('labels.minden_szakember') }}</small></summary>
        <form class="calendar-date-form" data-auto-filter="calendar" method="get" action="{{ route($calendarRoute) }}">
            <div class="calendar-filter-field calendar-filter-date"><label for="calendar-date">{{ __('workspace.datum') }}</label><input id="calendar-date" type="date" name="date" value="{{ $date }}"></div>
            <input type="hidden" name="view" value="{{ $week ? 'week' : 'day' }}">
            @if(auth()->user()->role === 'owner')
                <div class="calendar-filter-field"><label for="calendar-staff">{{ __('workspace.munkatars') }}</label><select id="calendar-staff" name="staff_id"><option value="">{{ __('workspace.minden_szakember') }}</option>@foreach($staffOptions as $person)<option value="{{ $person->id }}" @selected($selectedStaffId === $person->id)>{{ $person->name }}</option>@endforeach</select></div>
            @elseif($selectedStaffId)
                <input type="hidden" name="staff_id" value="{{ $selectedStaffId }}">
            @endif
            <button class="button secondary small">{{ __('workspace.ugras') }}</button>
        </form>
        </details>
    </div>
</div>
