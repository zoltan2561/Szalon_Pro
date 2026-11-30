@php($appearance = old('appearance', $brand))
<section class="panel" id="arculat"><p class="eyebrow">{{ __('workspace.02_arculat') }}</p><h2>{{ __('workspace.a_te_stilusod') }}</h2>
    <input type="hidden" name="theme" value="{{ $salon->theme }}">
    <p class="settings-note">{{ __('workspace.jelenlegi_kiindulopont') }} <strong>{{ $brand['label'] }}</strong>{{ __('workspace.a_mentes_az_osszes_beallitast_egyutt_rogziti') }}</p>
    <div class="form-grid three">
        <label>{{ __('workspace.fooldali_elrendezes') }}<select name="appearance[layout]"><option value="split" @selected(($appearance['layout'] ?? 'split') === 'split')>{{ __('workspace.atelier_ivelt_kepes_elrendezes') }}</option><option value="immersive" @selected(($appearance['layout'] ?? '') === 'immersive')>{{ __('workspace.nagy_kepes_nyitooldal') }}</option></select></label>
        <label>{{ __('workspace.betukeszlet') }}<select name="font"><option value="serif" @selected(old('font',$salon->font)==='serif')>{{ __('workspace.playfair_display_elegans') }}</option><option value="sans" @selected(old('font',$salon->font)==='sans')>{{ __('workspace.dm_sans_letisztult') }}</option></select></label>
        <label>{{ __('workspace.sarkok') }}<select name="appearance[radius]">@foreach(['4'=>__('workspace.finoman_szogletes'),'8'=>__('labels.visszafogott'),'16'=>__('workspace.lagy'),'24'=>__('workspace.kerekitett')] as $value=>$label)<option value="{{ $value }}" @selected((string)($appearance['radius'] ?? '8') === (string)$value)>{{ $label }}</option>@endforeach</select></label>
    </div>
    <div class="appearance-colors">
        <label>{{ __('workspace.arculati_szin') }}<input type="color" name="accent" value="{{ old('accent',$salon->accent) }}" required></label>
        @foreach(['paper'=>__('workspace.oldal_hattere'),'surface'=>__('workspace.kiemelt_feluletek'),'ink'=>__('workspace.fo_szovegszin'),'muted'=>__('workspace.masodlagos_szoveg'),'line'=>__('workspace.elvalasztok')] as $key=>$label)<label>{{ $label }}<input type="color" name="appearance[{{ $key }}]" value="{{ $appearance[$key] }}" required></label>@endforeach
    </div>
    <p class="settings-note">{{ __('workspace.a_gombok_feliratszine_az_arculati_szinhez_igazodik_a_szoveg_es_a_hattere') }}</p>
    <div class="appearance-preview" data-appearance-preview role="group" aria-label="{{ __('workspace.elo_minta_az_arculatrol') }}">
        <p class="appearance-preview-label">{{ __('workspace.elo_minta_a_valtoztatast_mentes_elott_is_latod') }}</p>
        <div class="appearance-preview-card">
            <p class="appearance-preview-eyebrow" data-preview-eyebrow>{{ $appearance['eyebrow'] }}</p>
            <p class="appearance-preview-title" data-preview-title>{{ \Illuminate\Support\Str::before(trim((string) $salon->tagline), chr(10)) }}</p>
            <p class="appearance-preview-text">{{ __('workspace.rovid_minta_a_vendegoldalrol_szolgaltatas_idotartam_szabad_idopont') }}</p>
            <div class="appearance-preview-actions"><span class="appearance-preview-button" data-preview-cta>{{ $appearance['cta_label'] }}</span><span class="appearance-preview-chip">{{ __('workspace.kiemelt_felulet') }}</span></div>
        </div>
        <p class="settings-note appearance-preview-warning" data-preview-warning role="status" hidden></p>
    </div>
    <div class="form-grid"><label>{{ __('workspace.rovid_felirat_a_fo_uzenet_folott') }}<input name="appearance[eyebrow]" maxlength="100" value="{{ $appearance['eyebrow'] }}" required></label><label>{{ __('workspace.foglalasi_gomb_szovege') }}<input name="appearance[cta_label]" maxlength="40" value="{{ $appearance['cta_label'] }}" required></label></div>
    <label class="check"><input type="checkbox" name="appearance[show_team]" value="1" @checked($appearance['show_team'] ?? false)><span>{{ __('workspace.szakemberek_megjelenitese_a_fooldalon') }}</span></label>
    <label class="check"><input type="checkbox" name="appearance[show_gallery]" value="1" @checked($appearance['show_gallery'] ?? false)><span>{{ __('workspace.referenciafotok_megjelenitese_a_fooldalon') }}</span></label>
    <hr><h3>{{ __('workspace.logo_es_kepek') }}</h3><p class="settings-note">{{ $salon->demo ? __('workspace.a_bemutato_profil_generalt_hangulatkepet_hasznal') : __('workspace.a_nyilvanos_oldalon_kizarolag_a_sajat_feltoltott_fotod_jelenik_meg_kep_n') }} {{ __('workspace.sajat_fotoval_es_logoval_szemelyesse_teheted_az_oldalt') }}</p>
    @if($brand['show_hero'])<img class="upload-preview" src="{{ $brand['hero_mobile'] }}" alt="{{ __('workspace.jelenlegi_nyitokep') }}" width="800" height="500" loading="lazy">@endif
    <label>{{ __('workspace.nyitokep_fekvo_jpg_png_webp_legfeljebb_4_mb') }}<input type="file" name="hero_image" accept="image/png,image/jpeg,image/webp"></label>
    @if($salon->hero_image)<label class="check"><input type="checkbox" name="reset_hero" value="1"><span>{{ $salon->demo ? __('workspace.a_profil_eredeti_hangulatkepet_hasznalom') : __('workspace.a_sajat_nyitokepet_eltavolitom') }}</span></label>@endif
    <label>{{ __('workspace.sajat_logo_jpg_png_webp_legfeljebb_2_mb') }}<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
    @if($salon->logo)<label class="check"><input type="checkbox" name="reset_logo" value="1"><span>{{ $salon->demo ? __('workspace.a_szalonpro_logojat_hasznalom') : __('workspace.a_szalon_monogramjat_hasznalom') }}</span></label>@endif
    <label>{{ __('workspace.referenciafotok_legfeljebb_8_kep_kepenkent_4_mb') }}<input type="file" name="gallery[]" accept="image/png,image/jpeg,image/webp" multiple></label>
    <label class="check"><input type="checkbox" name="clear_gallery" value="1"><span>{{ __('workspace.korabbi_referenciafotok_eltavolitasa_a_weboldalrol') }}</span></label>
    <label class="check"><input type="checkbox" name="content_rights" value="1" @checked(old('content_rights')) @required(!$salon->content_rights_accepted_at)><span>{{ __('workspace.a_megadott_szovegek_es_kepek_felhasznalasara_jogosult_vagyok') }}</span></label>
@if($salon->content_rights_accepted_at)<p class="settings-note">{{ __('workspace.a_felhasznalasi_jogokat_korabban_elfogadtad_uj_kepfeltoltesnel_kerjuk_er') }}</p>@endif
@error('content_rights')<p class="settings-note">{{ __('workspace.a_bongeszo_nem_orzi_meg_a_fajlvalasztast_valaszd_ki_ujra_a_feltoltendo_k') }}</p>@enderror
</section>
