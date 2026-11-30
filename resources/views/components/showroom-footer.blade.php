<footer class="showroom-footer">
    <div class="showroom-footer-inner">
        <div>
            @include('components.showroom-brand')
            <p>{{ __('showroom.'.$brand['theme'].'_title') }}</p>
        </div>
        <nav aria-label="{{ __('site.szoftlab_termekinformaciok') }}">
            <a href="{{ route('privacy') }}">{{ __('site.demo_adatkezelesi_minta') }}</a>
            <a href="https://szoftlab.hu/impresszum">{{ __('site.impresszum') }}</a>
            <a href="{{ route('login') }}">{{ $brand['content']['footer_login'] }}</a>
            <a href="https://szoftlab.hu/adatkezeles">{{ __('site.adatkezeles') }}</a>
            <a href="https://szoftlab.hu/termekek/szalonpro">{{ __('site.reszletek_es_arak') }}</a>
            <a href="https://szoftlab.hu/aszf">{{ __('site.aszf') }}</a>
            <a href="https://szoftlab.hu/kapcsolat">{{ __('site.kapcsolat') }}</a>
        </nav>
        <div class="showroom-footer-credit">
            <small>{{ __('showroom.note') }}</small>
            <small>{{ __('site.a_szoftlab_termeke') }} · <a href="{{ app(\App\Services\DemoJourney::class)->contact('footer') }}">{{ __('site.sajat_szalont_szeretnek') }}</a></small>
        </div>
    </div>
</footer>
