@if($salon->demo)
<section class="system-section atelier-section atelier-deep" id="rendszer" aria-labelledby="system-title"><div class="atelier-inner">
    <p class="atelier-kicker">{{ __('site.a_vendegoldal_mogott') }}</p><h2 id="system-title">{{ __('site.egy_szalonodhoz_igazithato_rendszer') }}</h2>
    <ul class="atelier-benefits">
        <li><x-icon name="sparkle" />{{ __('site.harom_kiindulo_stilus_szerkesztheto_szinek_es_feliratok_sajat_logo_es_ke') }}</li>
        <li><x-icon name="users" />{{ __('site.arak_idotartamok_alkalmas_szakemberek_es_egyeni_munkarendek') }}</li>
        <li><x-icon name="calendar-blank" />{{ __('site.naptar_kezi_foglalas_athelyezes_lemondas_es_vendegelozmenyek') }}</li>
    </ul>
    <div class="atelier-actions">
        <a class="atelier-action" href="{{ app(\App\Services\DemoJourney::class)->contact('system') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>
        @if($demoAccessAvailable)
            @include('components.demo-entry', ['label' => __('showroom.owner'), 'secondary' => true, 'showHint' => false])
        @else
            <a class="atelier-secondary" href="{{ route('admin.today') }}">{{ __('showroom.owner') }} <x-icon name="arrow-right" /></a>
        @endif
    </div>
</div></section>
@include('public.demo-start-faq')
@endif
