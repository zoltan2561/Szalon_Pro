<footer class="hub-footer">
    <div class="hub-wrap">
        <div class="hub-footer-main">
            <div>
                <a class="hub-wordmark" href="{{ route('home') }}">SzalonPRO</a>
                <p>{{ __('site.vendegfoglalas_es_napi_szalonkezeles_a_sajat_arculatoddal') }}</p>
            </div>
            <nav aria-label="{{ __('site.footer_navigation') }}">
                <a href="#szakagak">{{ __('site.szakagi_demok') }}</a>
                <a href="#sajat-arculat">{{ __('site.tulajdonosi_bemutato') }}</a>
                <a href="{{ route('login') }}">{{ $brand['content']['footer_login'] }}</a>
                <a href="{{ route('privacy') }}">{{ __('site.demo_adatkezelesi_minta') }}</a>
            </nav>
            <nav aria-label="{{ __('site.szoftlab_termekinformaciok') }}">
                <a href="https://szoftlab.hu/termekek/szalonpro">{{ __('site.reszletek_es_arak') }}</a>
                <a href="https://szoftlab.hu/impresszum">{{ __('site.impresszum') }}</a>
                <a href="https://szoftlab.hu/adatkezeles">{{ __('site.adatkezeles') }}</a>
                <a href="https://szoftlab.hu/aszf">{{ __('site.aszf') }}</a>
                <a href="https://szoftlab.hu/kapcsolat">{{ __('site.kapcsolat') }}</a>
            </nav>
        </div>
        <div class="hub-footer-meta"><small>{{ __('showroom.note') }}</small><small>{{ __('site.a_szoftlab_termeke') }} · <a href="{{ app(\App\Services\DemoJourney::class)->contact('footer') }}">{{ __('site.sajat_szalont_szeretnek') }}</a></small></div>
    </div>
</footer>
