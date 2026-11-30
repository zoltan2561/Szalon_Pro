@if($salon->demo)
<section class="system-section" id="rendszer" aria-labelledby="system-title"><div class="wrap">
    <div class="system-heading"><div><p class="eyebrow">{{ __('site.a_vendegoldal_mogott') }}</p><h2 id="system-title">{{ __('site.egy_szalonodhoz_igazithato_rendszer') }}</h2></div><p>{{ __('site.ez_a_mukodo_minta_megmutatja_a_vendegek_utjat_a_tulajdonosi_feluleten_ug') }}</p></div>
    <div class="system-grid">
        <article><x-icon name="sparkle" /><h3>{{ __('site.sajat_arculat') }}</h3><p>{{ __('site.harom_kiindulo_stilus_szerkesztheto_szinek_es_feliratok_sajat_logo_es_ke') }}</p></article>
        <article><x-icon name="users" /><h3>{{ __('site.szolgaltatas_es_csapat') }}</h3><p>{{ __('site.arak_idotartamok_alkalmas_szakemberek_es_egyeni_munkarendek') }}</p></article>
        <article><x-icon name="calendar-blank" /><h3>{{ __('site.napi_attekintes') }}</h3><p>{{ __('site.naptar_kezi_foglalas_athelyezes_lemondas_es_vendegelozmenyek') }}</p></article>
    </div>
    <div class="system-fit">
        <p><strong>{{ __('site.kinek_valo') }}</strong> {{ __('site.onallo_szepsegipari_szakembernek_vagy_egy_szalon_csapatanak_akik_kozos_n') }}</p>
        <p><strong>{{ __('site.hogyan_indul') }}</strong> {{ __('site.a_sajat_arculat_szolgaltatasok_es_munkaidok_beallitasa_utan_ellenorizhet') }}</p>
    </div>
    <div class="system-action"><div class="system-links"><a class="button" href="{{ route('booking.form') }}">{{ __('site.probald_ki_a_foglalast') }} <x-icon name="arrow-right" /></a>@include('components.demo-entry', ['secondary' => true, 'showHint' => false])@if($demoSalesContactUrl)<a class="button secondary" href="{{ app(\App\Services\DemoJourney::class)->contact('system') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>@endif</div><p>{{ __('site.a_bemutato_mintaadatokat_hasznal_kerjuk_ne_adj_meg_valodi_szemelyes_adat') }}</p></div>
</div></section>
@include('public.demo-start-faq')
@endif
