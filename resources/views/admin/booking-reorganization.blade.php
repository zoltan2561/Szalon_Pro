@if($booking->status === 'confirmed' && (auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings))
@php($mode = old('mode', request('mode') === 'swap' ? 'swap' : 'shift_day'))
<details id="booking-reorganize" class="panel booking-reorganization" @if(request('open_reorganization') || $errors->hasAny(['mode', 'shift_minutes', 'swap_booking_id', 'reorganization'])) open @endif>
    <summary><span><strong>{{ __('workspace.nap_atszervezese') }}</strong><small>{{ __('workspace.tobb_vendeg_eltolasa_vagy_ket_idopont_csereje') }}</small></span></summary>
    <p>{{ __('workspace.a_modositasokat_elobb_megmutatjuk_csak_a_kovetkezo_oldalon_veglegesited') }}</p>
    <form method="post" action="{{ route('admin.booking.reorganize.preview', $booking) }}" data-reorganization data-options-url="{{ route('admin.booking.reorganize.options', $booking) }}">@csrf
        <input type="hidden" name="revision" value="{{ $booking->revision }}">
        <fieldset><legend>{{ __('workspace.mit_szeretnel') }}</legend><label class="check"><input type="radio" name="mode" value="shift_day" @checked($mode === 'shift_day')><span>{{ __('workspace.ezt_es_az_aznapi_kesobbi_vendegeket_is_eltolom') }}</span></label><label class="check"><input type="radio" name="mode" value="swap" @checked($mode === 'swap')><span>{{ __('workspace.megcserelem_egy_masik_foglalassal') }}</span></label></fieldset>
        <fieldset data-reorganization-shift><label>{{ __('workspace.eltolas_percben') }}<input name="shift_minutes" type="number" min="-720" max="720" step="15" value="{{ old('shift_minutes', 60) }}"></label><p class="muted">{{ __('workspace.60_egy_oraval_kesobb_30_fel_oraval_korabban_csak') }} {{ $booking->staff->name }} {{ __('workspace.ezen_a_napon') }} {{ $booking->starts_at->setTimezone($salon->timezone)->format('H:i') }}{{ __('workspace.tol_kezdodo_meg_visszaigazolt_foglalasait_erinti_a_korabbi_es_mas_napokr') }}</p></fieldset>
        <fieldset data-reorganization-swap><legend>{{ __('workspace.melyik_foglalassal_cserelned_meg') }}</legend>
            <label>{{ __('workspace.a_masik_foglalas_napja') }}<input type="date" name="swap_date" value="{{ $swapDate }}" data-swap-date form="swap-date-{{ $booking->id }}"></label>
            <button class="button secondary" type="submit" form="swap-date-{{ $booking->id }}">{{ __('workspace.nap_foglalasainak_betoltese') }}</button>
            <p class="muted" role="status" data-swap-status>{{ $swapCandidates->isEmpty() ? __('workspace.ezen_a_napon_nincs_masik_cserelheto_foglalas') : __('workspace.valassz_egy_masik_vendeget_a_ket_foglalas_megtartja_a_sajat_szolgaltatas') }}</p>
            <div class="swap-candidates" data-swap-candidates>@foreach($swapCandidates as $candidate)<label class="swap-candidate"><input type="radio" name="swap_booking_id" value="{{ $candidate->id }}" @checked(old('swap_booking_id') == $candidate->id)><span><strong>{{ $candidate->starts_at->setTimezone($salon->timezone)->format('H:i') }} · {{ $candidate->guest->name }}</strong><small>{{ $candidate->service_name }} · {{ $candidate->duration_minutes }} {{ __('workspace.perc_9b246') }} {{ $candidate->staff->name }}</small></span></label>@endforeach</div>
            <p class="muted">{{ __('workspace.a_csere_a_kezdesi_idot_es_a_szakembert_is_felcsereli_csak_akkor_mentheto') }}</p>
        </fieldset>
        <button class="button" data-reorganization-preview>{{ __('workspace.valtozasok_attekintese') }}</button>
    </form>
    <form id="swap-date-{{ $booking->id }}" action="{{ route('admin.booking', $booking) }}#booking-reorganize" method="get" data-swap-date-form><input type="hidden" name="mode" value="swap"><input type="hidden" name="open_reorganization" value="1"></form>
</details>
@endif
