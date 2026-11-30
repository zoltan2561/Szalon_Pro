<div data-demo-hub>
    <section class="demo-hero wrap" aria-labelledby="demo-title">
        <div class="demo-hero-copy">
            <p class="eyebrow">{{ __('site.szalonpro_a_vendegeidnek_es_neked') }}</p>
            <h1 id="demo-title">{{ __('site.tobb_figyelem_a_vendegnek') }}<br><em>{{ __('site.tisztabb_kep_a_napodrol') }}</em></h1>
            <p class="demo-description">{{ __('site.online_idopontfoglalo_es_szalonkezelo_rendszer_fodraszatoknak_barberekne') }}</p>
            <p class="demo-lead"><strong>{{ __('site.4_900_ft_ho_bevezetesi_dij_nelkul') }}</strong> {{ __('site.a_vendeged_idopontot_foglal_te_atlatod_ki_erkezik_mikor_van_szabad_hely') }}</p>
            <div class="demo-hero-actions">@if($demoAccessAvailable)@include('components.demo-entry', ['showHint' => false])@else<a class="button" href="#napi-munka">{{ __('site.tulajdonosi_bemutato') }} <x-icon name="calendar-blank" /></a>@endif<a class="button secondary" href="{{ $demoGuestHomeUrl }}">{{ __('site.vendegkent_kiprobalom') }} <x-icon name="arrow-right" /></a></div>
            <a class="demo-text-link" href="{{ app(\App\Services\DemoJourney::class)->contact('hero') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a><p class="demo-trial-note">{{ __('site.mukodo_bemutato_mintaadatokkal_az_admin_jelszo_nelkul_olvasokent_jarhato') }}</p>
        </div>
        <figure class="demo-hero-photo"><img src="{{ asset('assets/branding/hair-hero-mobile.webp') }}" alt="{{ __('site.vilagos_szalonbelso_tukrokkel_es_fodraszszekekkel') }}" width="720" height="960" fetchpriority="high"><figcaption>{{ __('site.fodraszat_barber_manikur') }}<br><span>{{ __('site.ai_generalt_bemutato_hangulatkep') }}</span></figcaption></figure>
    </section>

    <section class="demo-industries wrap" id="szakagak" aria-labelledby="demo-industries-title">
        <div class="demo-section-heading"><div><p class="eyebrow">{{ __('site.a_te_szakmad_a_te_hangulatod') }}</p><h2 id="demo-industries-title">{{ __('site.nezd_meg_a_sajat_szakagad') }}</h2></div><p>{{ __('site.harom_kulon_bemutato_sajat_szolgaltatasokkal_es_naptarral_valassz_egyet') }}</p></div>
        <div class="demo-industry-grid">
            @foreach(['salon' => ['name' => __('site.fodraszat'), 'image' => 'hair', 'copy' => __('site.vagas_szin_es_a_kovetkezo_jo_hajnap'), 'detail' => __('site.szolgaltatasok_szakembervalasztas_es_korabbi_szinrecept')], 'barber' => ['name' => __('site.barber'), 'image' => 'barber', 'copy' => __('site.preciz_vagas_rendezett_nap'), 'detail' => __('site.haj_es_szakall_betero_vendegek_es_visszatero_fazonok')], 'nails' => ['name' => __('site.manikur_es_mukorom'), 'image' => 'nails', 'copy' => __('site.szin_forma_szemelyes_figyelem'), 'detail' => __('site.kezelesek_kovetkezo_alkalmak_es_szakmai_munkalap')]] as $style => $profile)
                @php
                    $profileUrl = $demoUrls[$style] ?? ($style === $brand['theme'] ? $demoGuestHomeUrl : null);
                    if ($profileUrl && rtrim($profileUrl, '/') === rtrim(route('home'), '/')) {
                        $profileUrl = $demoGuestHomeUrl;
                    }
                @endphp
                <article class="demo-industry demo-industry-{{ $style }}">
                    <div class="demo-industry-photo"><img src="{{ asset('assets/branding/'.$profile['image'].'-studio.webp') }}" alt="{{ $profile['name'] }} {{ __('site.ai_generalt_bemutato_szalonbelso') }}" width="960" height="720" loading="lazy"></div>
                    <div class="demo-industry-copy"><p class="eyebrow">{{ $profile['name'] }}</p><h3>{{ $profile['copy'] }}</h3><p>{{ $profile['detail'] }}</p>@if($profileUrl)<a class="demo-industry-link" href="{{ $profileUrl }}">{{ $profile['name'] }} {{ __('site.kiprobalasa') }} <x-icon name="arrow-right" /></a>@else<p class="muted">{{ __('site.ez_a_szakagi_bemutato_ezen_a_cimen_meg_nincs_osszekapcsolva') }}</p>@endif</div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="demo-workday" id="napi-munka" aria-labelledby="demo-workday-title"><div class="wrap">
        <div class="demo-section-heading"><div><p class="eyebrow">{{ __('site.a_szek_mogott_is_szamit_az_idod') }}</p><h2 id="demo-workday-title">{{ __('site.tudd_mi_kovetkezik') }}<br>{{ __('site.legyen_keznel_ami_kell') }}</h2></div><p>{{ __('site.a_napi_munkahoz_tartozo_muveletek_egy_helyen_erkezes_munkalap_lezaras_es') }}</p></div>
        <ol role="list" class="demo-workflow">
            <li><span class="demo-workflow-number" aria-hidden="true">1</span><div><h3>{{ __('site.a_vendeged_foglal') }}</h3><p>{{ __('site.szolgaltatast_szakembert_es_szabad_idopontot_valaszt_az_arat_es_az_idota') }}</p><a class="button secondary" href="{{ route('booking.form') }}">{{ __('site.kiprobalom_a_foglalast') }} <x-icon name="arrow-right" /></a></div><span class="demo-workflow-arrow" aria-hidden="true"><x-icon name="arrow-right" /></span></li>
            <li><span class="demo-workflow-number" aria-hidden="true">2</span><div><h3>{{ __('site.te_felkeszulten_varod') }}</h3><p>{{ __('site.latod_a_mai_vendegeket_es_a_kovetkezo_erkezest_a_munkalap_a_vendegelozme') }}</p>@if($demoAccessAvailable)@include('components.demo-entry', ['label' => __('site.megnezem_a_munkafeluletet'), 'secondary' => true, 'showHint' => false])@else<a href="{{ route('admin.today') }}">{{ __('site.tulajdonosi_felulet_megnyitasa') }} <x-icon name="arrow-right" /></a>@endif<small>{{ __('site.a_nyilvanos_demoban_a_vendegadatok_vedettek_mentes_nelkul_nezelodhetsz') }}</small></div><span class="demo-workflow-arrow" aria-hidden="true"><x-icon name="arrow-right" /></span></li>
            <li><span class="demo-workflow-number" aria-hidden="true">3</span><div><h3>{{ __('site.a_kovetkezo_alkalom_is_rendezett') }}</h3><p>{{ __('site.rogzited_a_munkat_visszanezed_az_elozmenyeket_es_a_meglevo_vendegnek_uj') }}</p>@include('components.demo-entry', ['label' => __('site.vendegkezeles_megnyitasa'), 'destination' => 'admin.guests', 'secondary' => true, 'showHint' => false])</div></li>
        </ol>
        <div class="demo-roles"><article><x-icon name="scissors" /><div><h3>{{ __('site.munkatarskent') }}</h3><p>{{ __('site.a_sajat_napod_vendegeid_es_a_munkadhoz_engedelyezett_muveletek_kerulnek') }}</p></div></article><article><x-icon name="users" /><div><h3>{{ __('site.tulajdonoskent') }}</h3><p>{{ __('site.a_csapat_naptarat_a_szolgaltatasokat_es_az_uzlet_mukodeset_is_attekinthe') }}</p></div></article></div>
        <div class="demo-roles"><article><x-icon name="calendar-blank" /><div><h3>{{ __('site.google_naptar_szinkron') }}</h3><p>{{ __('site.a_kapcsolt_naptar_foglaltsaga_is_szamit_az_idopontvalasztasnal_a_foglala') }}</p></div></article><article><x-icon name="envelope-simple" /><div><h3>{{ __('site.e_mail_ertesitesek') }}</h3><p>{{ __('site.visszaigazolasok_es_emlekeztetok_segitik_a_vendegeidet_hogy_tudjak_mikor') }}</p></div></article></div>
    </div></section>

    <section class="demo-pricing wrap" id="arak" aria-labelledby="demo-pricing-title">
        <div class="demo-pricing-summary"><p class="eyebrow">{{ __('site.arak') }}</p><h2 id="demo-pricing-title">{{ __('site.a_sajat_szalonod_rendszere') }}</h2><p class="demo-pricing-amount">{{ __('site.4_900_ft_ho') }}</p><p>{{ __('site.afa_mentes_ar_alanyi_adomentes') }}</p><p>{{ __('site.nincs_husegido_30_napos_felmondassal_barmikor_lemondhato') }}</p><p>{{ __('site.bevezetesi_dij_nelkul_a_szerzodes_annak_a_honapnak_a_vegen_szunik_meg_am') }} <a href="https://szoftlab.hu/aszf">{{ __('site.reszletek_az_aszf_ben') }}</a>.</p><p><a href="https://szoftlab.hu/termekek/szalonpro">{{ __('site.reszletek_es_arak') }}</a></p>@if($demoSalesContactUrl)<a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('pricing') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>@endif</div>
        <div class="demo-pricing-includes"><h3>{{ __('site.mit_tartalmaz') }}</h3><ul><li>{{ __('site.online_foglalooldal_sajat_arculattal') }}</li><li>{{ __('site.admin_mai_nap_naptar_vendegek_foglalasok_szolgaltatasok_csapat_es_munkar') }}</li><li>{{ __('site.google_naptar_szinkron') }}</li><li>{{ __('site.e_mail_ertesitesek') }}</li></ul></div>
    </section>

    @include('public.demo-start-faq')

    <section class="demo-brand-section wrap" id="sajat-arculat" aria-labelledby="demo-brand-title"><p class="eyebrow">{{ __('site.a_sajat_szalonodra_hangolva') }}</p><div class="demo-brand-grid"><h2 id="demo-brand-title">{{ __('site.a_vendeg_a_te') }}<br>{{ __('site.szalonodat_ismerje_fel') }}</h2><div><p>{{ __('site.sajat_nev_logo_szinek_es_kepek_a_szolgaltatasaid_araiddal_es_idotartamai') }}</p><p>{{ __('site.a_szakagi_bemutatok_kiindulopontok_a_megrendelt_feluletet_a_vallalkozaso') }}</p><a class="demo-text-link" href="{{ $demoGuestHomeUrl }}">{{ __('site.megnezem_a_vendegoldal_peldajat') }} <x-icon name="arrow-right" /></a></div></div></section>

    <section class="demo-contact" id="kapcsolat" aria-labelledby="demo-contact-title"><div class="wrap"><p class="eyebrow">{{ __('site.nezd_meg_hogyan_illene_hozzad') }}</p><h2 id="demo-contact-title">{{ __('site.a_kovetkezo_bemutato') }}<br>{{ __('site.szoljon_a_te_szalonodrol') }}</h2><p>{{ __('site.ird_meg_milyen_szakagban_dolgozol_egyedul_vagy_csapattal_es_mire_szeretn') }}</p><div class="demo-contact-actions">@if($demoSalesContactUrl)<a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('contact') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>@endif<a class="demo-contact-secondary" href="#szakagak">{{ __('site.elobb_kiprobalom_a_demokat') }}</a></div><p class="demo-disclosure">{{ __('site.a_bemutatoban_szereplo_szalonok_vendegek_es_foglalasok_mintaadatok_kerju') }}</p></div></section>
</div>
