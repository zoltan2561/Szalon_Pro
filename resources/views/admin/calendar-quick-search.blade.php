@if($canManageBookings && $calendarStaff->where('active', true)->isNotEmpty())
<details class="calendar-find-slots">
    <summary>{{ __('workspace.szabad_idopontot_keresek_munkatars_szerint') }}</summary>
    <p><small>{{ __('workspace.a_foglalhato_idoket_a_szolgaltatas_es_a_munkarend_alapjan_ellenorizzuk') }}</small></p>
    <div>@foreach($calendarStaff->where('active', true) as $person)<a href="{{ route('admin.create', ['date' => $date, 'staff_id' => $person->id]) }}"><strong>{{ $person->name }}</strong><span>{{ __('workspace.szabad_idopontok_keresese') }}</span></a>@endforeach</div>
</details>
@endif
