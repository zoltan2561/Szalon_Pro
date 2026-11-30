@extends('layouts.admin')
@section('title', __('workspace.varolista'))
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.ha_felszabadul_egy_idopont') }}</p><h1>{{ __('workspace.varolista') }}</h1><p class="muted">{{ $automatic ? __('workspace.a_hozzajarult_vendegek_automatikus_ajanlatot_kapnak_a_helyet_a_vendeg_me') : __('workspace.most_kezzel_egyeztetsz_a_vendegekkel_az_automatikus_ajanlat_a_modulok_ol') }}</p></div></div>
<div class="booking-grid"><div>
    <section class="panel"><h2>{{ __('workspace.varakozo_vendegek') }}</h2>
        @forelse($entries as $entry)
            <div class="history-row"><div><strong>{{ $entry->guest->name }}</strong><p>{{ $entry->service->name }}{{ $entry->staff ? ' · '.$entry->staff->name : (' '.__('workspace.barmelyik_szakember_59cb7')) }}{{ $entry->preferred_date ? ' · '.$entry->preferred_date->format(__('salon.date_format')) : '' }}</p><p>{{ $entry->guest->phone ?: $entry->guest->email }}{{ $entry->note ? ' · '.$entry->note : '' }}</p></div>
                @if(auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)
                    <div><div class="actions"><a class="button secondary" href="{{ route('admin.create', array_filter(['guest_id' => $entry->guest_id, 'service_id' => $entry->service_id, 'staff_id' => $entry->staff_id, 'date' => $entry->preferred_date?->toDateString(), 'waitlist_entry_id' => $entry->id])) }}">{{ __('workspace.idopont_keresese') }}</a><form method="post" action="{{ route('admin.waitlist.cancel', $entry) }}">@csrf<button class="button secondary">{{ __('workspace.lezaras') }}</button></form></div>
                    @if(!$entry->notification_consent_at)<details><summary>{{ __('workspace.ertesitest_ker_a_vendeg') }}</summary><form method="post" action="{{ route('admin.waitlist.consent', $entry) }}">@csrf<label class="check"><input type="checkbox" name="notify_consent" value="1" required><span>{{ __('workspace.a_vendeg_ker_ertesitest_a_megfelelo_szabad_helyekrol') }}</span></label><button class="button secondary">{{ __('workspace.keres_rogzitese') }}</button></form></details>@else<p class="muted">{{ __('workspace.a_vendeg_ker_ertesitest_a_szabad_helyekrol') }}</p>@endif</div>
                @endif
            </div>
        @empty
            <p class="muted">{{ __('workspace.most_nincs_varakozo_vendeg') }}</p>
        @endforelse
        {{ $entries->links() }}
    </section>
    @if($recent->isNotEmpty())<section class="panel"><h2>{{ __('workspace.nemreg_lezart_keresek') }}</h2>@foreach($recent as $entry)<div class="history-row"><div><strong>{{ $entry->guest->name }}</strong><p>{{ $entry->service->name }} · {{ $entry->status === 'booked' ? __('labels.foglalva') : __('workspace.lezarva') }}</p></div>@if($entry->booking)<a href="{{ route('admin.booking', $entry->booking) }}">{{ __('workspace.foglalas_674ba') }}</a>@endif</div>@endforeach</section>@endif
</div>
@if(auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)
<aside class="panel"><h2>{{ __('workspace.uj_varolistas_keres') }}</h2><form method="post" action="{{ route('admin.waitlist.store') }}">@csrf
    <label>{{ __('workspace.szolgaltatas') }}<select name="service_id" required><option value="">{{ __('workspace.valassz_szolgaltatast') }}</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>{{ $service->name }}</option>@endforeach</select></label>
    @if(auth()->user()->role === 'owner')<label>{{ __('workspace.szakember') }}<select name="staff_id"><option value="">{{ __('workspace.barmelyik_alkalmas_szakember') }}</option>@foreach($staff as $person)<option value="{{ $person->id }}" @selected(old('staff_id') == $person->id)>{{ $person->name }}</option>@endforeach</select></label>@else<p class="muted">{{ __('workspace.szakember_004f9') }} {{ $staff->first()?->name }}</p>@endif
    <label>{{ __('workspace.kivant_nap') }} <span class="muted">{{ __('workspace.opcionalis') }}</span><input type="date" name="preferred_date" value="{{ old('preferred_date') }}"></label>
    <label>{{ __('workspace.utolso_megfelelo_nap') }} <span class="muted">{{ __('workspace.opcionalis') }}</span><input type="date" name="preferred_until" value="{{ old('preferred_until') }}"></label>
    <div class="form-grid"><label>{{ __('workspace.ettol_az_oratol') }}<input type="time" name="time_from" value="{{ old('time_from') }}"></label><label>{{ __('workspace.eddig_az_oraig') }}<input type="time" name="time_until" value="{{ old('time_until') }}"></label></div>
    <hr><label>{{ __('workspace.meglevo_vendeg') }}<select name="guest_id"><option value="">{{ __('workspace.uj_vendeget_adok_meg') }}</option>@foreach($guests as $guest)<option value="{{ $guest->id }}" @selected(old('guest_id') == $guest->id)>{{ $guest->name }} · {{ $guest->phone ?: $guest->email }}</option>@endforeach</select></label>
    <p class="muted">{{ __('workspace.meglevo_vendegnel_az_alabbi_adatokat_hagyd_uresen') }}</p>
    <label>{{ __('workspace.uj_vendeg_neve') }}<input name="name" value="{{ old('name') }}" maxlength="120"></label>
    <div class="form-grid"><label>{{ __('workspace.telefon') }}<input name="phone" type="tel" value="{{ old('phone') }}" maxlength="40"></label><label>{{ __('workspace.e_mail_cim') }}<input name="email" type="email" value="{{ old('email') }}"></label></div>
    <p class="muted">{{ __('workspace.legalabb_egy_elerhetoseg_kell_az_egyezteteshez') }}</p>
    <label>{{ __('workspace.rovid_egyeztetesi_megjegyzes') }}<textarea name="note" rows="2" maxlength="255">{{ old('note') }}</textarea></label><p class="muted">{{ __('workspace.erzekeny_vagy_egeszsegugyi_adatot_ide_ne_irj') }}</p>
    <label class="check"><input type="checkbox" name="notify_consent" value="1" @checked(old('notify_consent'))><span>{{ __('workspace.a_vendeg_ker_ertesitest_a_megfelelo_szabad_helyekrol') }}</span></label>
    <button class="button full">{{ __('workspace.felvetel_a_varolistara') }}</button>
</form></aside>
@endif
</div>
@if($offers->isNotEmpty())<section class="panel"><h2>{{ __('workspace.szabadhely_ajanlatok') }}</h2>@foreach($offers as $offer)<div class="history-row"><div><strong>{{ $offer->entry->guest->name }}</strong><p>{{ $offer->entry->service->name }} · {{ $offer->starts_at->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }} · {{ $offer->staff->name }}</p></div><span class="badge">{{ ['pending'=>__('workspace.kuldesre_var'),'retry'=>__('workspace.ujraprobaljuk'),'sending'=>__('workspace.kuldes_folyamatban'),'sent'=>__('workspace.ertesites_elkuldve'),'accepted'=>__('labels.lefoglalva'),'expired'=>__('workspace.lejart'),'obsolete'=>__('workspace.mar_nem_aktualis'),'failed'=>__('workspace.nem_sikerult_kuldeni'),'uncertain'=>__('workspace.a_kuldes_eredmenye_nem_ismert')][$offer->status] ?? __('workspace.ellenorzendo') }}</span></div>@endforeach</section>@endif
@endsection
