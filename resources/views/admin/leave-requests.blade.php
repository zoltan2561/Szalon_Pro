@extends('layouts.admin')
@section('title', __('labels.szabadnapok'))
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.tervezzunk_elore') }}</p><h1>{{ __('workspace.szabadnapok') }}</h1><p class="muted">{{ __('workspace.a_keres_meg_nem_modositja_a_naptarat_a_jovahagyott_napokra_mar_nem_lehet') }}</p></div></div>
<div class="booking-grid"><div>
    <section class="panel"><h2>{{ __('workspace.keresek_es_dontesek') }}</h2>
        @forelse($requests as $leave)
            <article class="leave-request-row">
                <div class="section-heading"><h3>{{ $leave->staff->name }}</h3><span class="badge {{ $leave->status === 'approved' ? 'completed' : '' }}">{{ ['pending'=>__('workspace.dontesre_var'),'approved'=>__('workspace.jovahagyva'),'rejected'=>__('workspace.elutasitva'),'withdrawn'=>__('labels.visszavonva')][$leave->status] }}</span></div>
                <p><strong>{{ $leave->starts_on->format(__('salon.date_format')) }} – {{ $leave->ends_on->format(__('salon.date_format')) }}</strong></p>
                @if($leave->note)<p>{{ $leave->note }}</p>@endif
                @if($leave->review_note)<p class="muted">{{ __('workspace.tulajdonosi_valasz') }} {{ $leave->review_note }}</p>@endif
                @if(($conflicts[$leave->id] ?? collect())->isNotEmpty())<div class="notice"><strong>{{ __('workspace.elobb_ezeket_a_foglalasokat_kell_rendezni') }}</strong><ul>@foreach($conflicts[$leave->id] as $visit)<li><a href="{{ route('admin.booking', $visit) }}">{{ $visit->starts_at->setTimezone($salon->timezone)->format(__('salon.short_date_time_format')) }} · {{ $visit->guest->name }}</a></li>@endforeach</ul></div>@endif
                @if(auth()->user()->role === 'owner' && $leave->status === 'pending')
                    <form method="post" action="{{ route('admin.leave.review', $leave) }}">@csrf
                        <label>{{ __('workspace.rovid_valasz') }} <span class="muted">{{ __('workspace.opcionalis') }}</span><input name="review_note" maxlength="255"></label>
                        <div class="actions"><button class="button" name="action" value="approve" @disabled(($conflicts[$leave->id] ?? collect())->isNotEmpty())>{{ __('workspace.szabadnapok_jovahagyasa') }}</button><button class="button secondary" name="action" value="reject">{{ __('workspace.elutasitas') }}</button></div>
                    </form>
                @endif
                @if($leave->status === 'pending' || (auth()->user()->role === 'owner' && $leave->status === 'approved'))<form method="post" action="{{ route('admin.leave.review', $leave) }}">@csrf<button class="text-button" name="action" value="withdraw">{{ $leave->status === 'approved' ? __('workspace.jovahagyas_visszavonasa') : __('workspace.keres_visszavonasa') }}</button></form>@endif
            </article>
        @empty<p class="muted">{{ __('workspace.meg_nincs_szabadnapkeres_uj_kerest_az_urlapon_adhatsz_meg') }}</p>@endforelse
        {{ $requests->links() }}
    </section>
</div><aside class="panel"><h2>{{ __('workspace.szabadnapot_kerek') }}</h2><form method="post" action="{{ route('admin.leave.store') }}">@csrf
    @if(auth()->user()->role === 'owner')<label>{{ __('workspace.munkatars') }}<select name="staff_id" required>@foreach($staff as $person)<option value="{{ $person->id }}" @selected(old('staff_id') == $person->id)>{{ $person->name }}</option>@endforeach</select></label>@else<p>{{ $staff->first()?->name }}</p>@endif
    <div class="form-grid"><label>{{ __('workspace.elso_nap') }}<input type="date" name="starts_on" value="{{ old('starts_on') }}" min="{{ now($salon->timezone)->toDateString() }}" required></label><label>{{ __('workspace.utolso_nap') }}<input type="date" name="ends_on" value="{{ old('ends_on') }}" min="{{ now($salon->timezone)->toDateString() }}" required></label></div>
    <label>{{ __('workspace.megjegyzes') }} <span class="muted">{{ __('workspace.opcionalis') }}</span><textarea name="note" rows="2" maxlength="255">{{ old('note') }}</textarea></label>
    <p class="muted">{{ __('workspace.egy_keres_legfeljebb_31_napra_szolhat_a_tulajdonos_ellenorzi_a_mar_megle') }}</p><button class="button full">{{ __('workspace.keres_elkuldese') }}</button>
</form></aside></div>
@endsection
