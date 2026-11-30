@if(auth()->user()->canViewGuestNotes() && !$booking->guest->anonymized_at)
<details id="work-notes" class="panel work-notes" @if($errors->hasAny(['work_notes', 'work_notes.*', 'photos', 'photos.*'])) open @endif>
    <summary><span><strong>{{ __('workspace.szakmai_munkalap') }}</strong><small>{{ count($booking->work_photos ?? []) ? count($booking->work_photos).(' '.__('workspace.referenciafoto').' ') : '' }}{{ \Illuminate\Support\Str::limit($booking->work_notes['formula'] ?? $booking->work_notes['style'] ?? $booking->work_notes['note'] ?? __('workspace.szin_termek_fazon_es_megjegyzes_ehhez_a_latogatashoz'), 110) }}</small></span></summary>
    <p class="muted">{{ __('workspace.jegyezd_fel_mivel_dolgoztal_hogy_legkozelebb_konnyu_legyen_folytatni_a_v') }}</p>
    @if($previousWorkNotes)
    <aside class="previous-work-notes" aria-label="{{ __('workspace.elozo_munkalap_elonezete') }}">
        <strong>{{ __('workspace.elozo_munkalap') }} {{ $previousWorkNotes->starts_at->setTimezone($salon->timezone)->format(__('salon.date_format')) }}</strong>
        <p>{{ \Illuminate\Support\Str::limit(collect($previousWorkNotes->work_notes ?? [])->filter()->implode(' · '), 180) ?: __('workspace.referenciafotok_az_elozo_latogatasrol') }}</p>
        <a href="{{ route('admin.booking', $previousWorkNotes) }}#work-notes">{{ __('workspace.elozo_munkalap_megnyitasa') }}</a>
        <small>{{ __('workspace.a_korabbi_munkalap_kulon_latogatashoz_tartozik') }}</small>
    </aside>
    @endif
    <form method="post" enctype="multipart/form-data" action="{{ route('admin.booking.notes', $booking) }}">@csrf
        <input type="hidden" name="notes_revision" value="{{ $booking->notes_revision }}">
        <div class="form-grid">
            <label>{{ __('workspace.szin_vagy_recept') }}<input name="work_notes[formula]" maxlength="1500" value="{{ old('work_notes.formula', $booking->work_notes['formula'] ?? '') }}" placeholder="{{ __('workspace.peldaul_festekarnyalat_vagy_koromszin') }}"></label>
            <label>{{ __('workspace.felhasznalt_termekek') }}<input name="work_notes[products]" maxlength="1500" value="{{ old('work_notes.products', $booking->work_notes['products'] ?? '') }}"></label>
        </div>
        <label>{{ __('workspace.fazon_forma_technika') }}<input name="work_notes[style]" maxlength="1500" value="{{ old('work_notes.style', $booking->work_notes['style'] ?? '') }}"></label>
        <label>{{ __('workspace.fontos_a_kovetkezo_alkalomhoz') }}<textarea name="work_notes[note]" rows="3" maxlength="1500">{{ old('work_notes.note', $booking->work_notes['note'] ?? '') }}</textarea></label>
        @if($booking->work_photos)<div class="visit-photos">@foreach($booking->work_photos as $photo)<figure><img src="{{ route('admin.booking.photo', [$booking, $loop->index]) }}" alt="{{ __('workspace.szakmai_referenciafoto') }} {{ $loop->iteration }}" loading="lazy"><label class="check"><input type="checkbox" name="remove_photos[]" value="{{ $loop->index }}"><span>{{ __('workspace.foto_torlese_menteskor') }}</span></label></figure>@endforeach</div>@endif
        <details><summary>{{ __('workspace.referenciafoto_hozzaadasa') }}</summary><label>{{ __('workspace.legfeljebb_4_foto_kepenkent_4_mb') }}<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></label><p class="muted">{{ __('workspace.csak_a_vendeg_altal_engedelyezett_szakmai_fotot_tolts_fel_egeszsegugyi_v') }}</p></details>
        <button class="button secondary">{{ __('workspace.munkalap_mentese') }}</button>
        @if($booking->notes_updated_at)<p class="muted">{{ __('workspace.utoljara_mentve') }} {{ $booking->notes_updated_at->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }}</p>@endif
    </form>
</details>
@endif
