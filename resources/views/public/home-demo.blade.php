@php
    $profiles = ['salon' => __('site.fodraszat'), 'barber' => __('site.barber'), 'nails' => __('site.kormos')];
    $samples = [
        'salon' => ['minutes' => 60, 'price' => 12000],
        'barber' => ['minutes' => 30, 'price' => 6500],
        'nails' => ['minutes' => 60, 'price' => 8500],
    ];
    foreach ($samples as $style => $sample) {
        $samples[$style]['details'] = array_key_first(config('showroom.team.'.$style)).' · '.$sample['minutes'].' '.__('booking.min').' · '.number_format($sample['price'], 0, '.', app()->getLocale() === 'en' ? ',' : ' ').' Ft';
    }
    $ownerLinks = array_map(
        static fn (string $url): string => \Illuminate\Support\Uri::of($url)
            ->withPath(route('login', absolute: false))->replaceQuery([])->withFragment('demo-access')->toString(),
        $demoUrls
    );
    $guestLinks = $demoGuestUrls + ['salon' => $demoGuestHomeUrl];
@endphp
<div class="showroom-hub" data-demo-hub data-world="salon"
    @foreach(array_keys($profiles) as $style)
        data-default-{{ $style }}="{{ __('showroom.'.$style.'_name') }}"
        data-title-{{ $style }}="{{ __('hub.identity.preview_title_'.$style) }}"
        data-placeholder-{{ $style }}="{{ __('hub.identity.placeholder_'.$style) }}"
    @endforeach>
    <section class="hub-wrap showroom-stage" aria-labelledby="hub-hero-title">
        <div class="stage-copy">
            <p class="eyebrow">{{ __('hub.hero.eyebrow') }}</p>
            <h1 id="hub-hero-title">{{ __('hub.hero.title_start') }} <em>{{ __('hub.hero.title_emphasis') }}</em> {{ __('hub.hero.title_end') }}</h1>
            <p>{{ __('hub.hero.lead') }}</p>
            <a class="stage-price" href="#arak">{{ __('site.4_900_ft_ho_bevezetesi_dij_nelkul') }}</a>
            <fieldset class="stage-picker" data-world-picker><legend>{{ __('showroom.select') }}</legend>
                @foreach($profiles as $style => $label)
                    <label class="profile-{{ $style }}"><input type="radio" name="hero-world" value="{{ $style }}" @checked($style === 'salon')><span>{{ $label }}</span></label>
                @endforeach
            </fieldset>
            @foreach($guestLinks as $style => $url)
                <div class="stage-actions preview-{{ $style }}" data-world-only="{{ $style }}">
                    <a class="button" href="{{ $url }}" data-demo-open>{{ __('hub.hero.open_demo') }} <x-icon name="arrow-right" /></a>
                    @if($style === 'salon' && $demoAccessAvailable)
                        @include('components.demo-entry',['label'=>__('showroom.owner'),'showHint'=>false,'secondary'=>true])
                    @else
                        <a class="hub-text-action" href="{{ $style === 'salon' ? route('admin.today') : $ownerLinks[$style] }}">{{ __('showroom.owner') }} <x-icon name="arrow-right" /></a>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="stage-scene" aria-label="{{ __('hub.hero.preview') }}">
            @foreach($profiles as $style => $label)
                <img class="stage-photo" fetchpriority="{{ $style === 'salon' ? 'high' : 'low' }}" data-world-only="{{ $style }}" src="{{ asset('assets/showroom-v171/'.$style.'/hero-800.webp') }}" srcset="{{ asset('assets/showroom-v171/'.$style.'/hero-480.webp') }} 480w, {{ asset('assets/showroom-v171/'.$style.'/hero-800.webp') }} 800w, {{ asset('assets/showroom-v171/'.$style.'/hero-1600.webp') }} 1600w" sizes="(max-width:767px) 92vw, 500px" width="800" height="1000" alt="">
            @endforeach
            <div id="sample-times" class="hub-slot-preview" role="group" aria-label="{{ __('showroom.sample_time') }}">
                @foreach($profiles as $style => $label)
                    <div data-world-only="{{ $style }}">
                        <small data-sample-name>{{ __('showroom.'.$style.'_name') }}</small>
                        <strong>{{ __('showroom.agenda_service.'.$style) }}</strong>
                        <span class="sample-details">{{ $samples[$style]['details'] }}</span>
                        <img src="{{ asset('assets/showroom-v171/'.$style.'/service-1-480.webp') }}" width="480" height="320" alt="">
                        <b>{{ __('showroom.sample_time') }} · {{ __('showroom.owner') }}</b>
                        <div class="hub-slot-times">
                            @foreach(['09:30', '11:00', '14:30'] as $time)
                                <button type="button" data-sample-time="{{ $time }}" aria-pressed="{{ $time === '11:00' ? 'true' : 'false' }}" disabled>{{ $time }}</button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <span class="stage-notice">22:48 · {{ __('hub.timeline.booking') }}</span>
            <span class="stage-address" aria-live="polite"><span data-preview-slug>szalonod</span>.szalon.pro</span>
        </div>
    </section>

    <div class="hub-quick-actions" hidden>
        <a href="#arak">{{ __('site.arak_39790') }}</a>
        <a class="button" href="{{ $guestLinks['salon'] }}" data-selected-demo>{{ __('hub.hero.open_demo') }} <x-icon name="arrow-right" /></a>
    </div>

    <div class="hub-marquee" aria-label="{{ __('hub.services') }}"><div class="hub-marquee-track"><span>{{ __('hub.services') }}</span><span aria-hidden="true">{{ __('hub.services') }}</span></div></div>

    <section class="hub-night hub-section" id="napi-munka"><div class="hub-wrap hub-night-grid">
        <div class="hub-night-heading"><p class="eyebrow">{{ __('site.napi_munka') }}</p><h2>{{ __('hub.timeline.title') }}</h2><p>{{ __('hub.timeline.lead') }}</p></div>
        <ol class="showroom-timeline" role="list">
            @foreach(['booking' => '22:48', 'manage' => '01:12', 'confirm' => '01:13', 'morning' => '08:00'] as $step => $time)
                <li data-reveal><time>{{ $time }}</time><div><h3>{{ __('hub.timeline.'.$step) }}</h3><p>{{ __('hub.timeline.'.$step.'_detail') }}</p>@if($step === 'morning')<a class="hub-shot" href="{{ asset('assets/hub-admin-03/day-calendar.webp') }}">@include('components.hub-screenshot', ['shot' => 'day-calendar', 'alt' => __('showroom.today')])</a>@endif</div></li>
            @endforeach
        </ol>
        <small class="hub-sample">{{ __('hub.sample') }}</small>
    </div></section>

    <section class="hub-wrap hub-section hub-identity" id="sajat-arculat">
        <div class="hub-identity-copy"><p class="eyebrow">{{ __('hub.identity.eyebrow') }}</p><h2>{{ __('hub.identity.title') }}</h2><p>{{ __('hub.identity.lead') }}</p>
            <div class="hub-name-field"><label for="hub-salon-name">{{ __('hub.identity.label') }}</label><input id="hub-salon-name" type="text" maxlength="32" autocomplete="off" placeholder="{{ __('hub.identity.placeholder_salon') }}" data-name-input></div>
            <fieldset class="stage-picker" data-world-picker><legend>{{ __('showroom.select') }}</legend>
                @foreach($profiles as $style => $label)<label class="profile-{{ $style }}"><input type="radio" name="identity-world" value="{{ $style }}" @checked($style === 'salon')><span>{{ $label }}</span></label>@endforeach
            </fieldset>
            <a class="button hub-identity-cta" href="{{ app(\App\Services\DemoJourney::class)->contact('identity') }}">{{ __('hub.identity.cta') }} <x-icon name="arrow-right" /></a>
        </div>
        <div class="hub-identity-preview">
        <fieldset class="stage-picker" data-preview-mode><legend class="sr-only">{{ __('hub.hero.preview') }}</legend>
            <label><input type="radio" name="preview-mode" value="guest" checked><span>{{ __('showroom.guest') }}</span></label>
            <label><input type="radio" name="preview-mode" value="owner"><span>{{ __('showroom.owner') }}</span></label>
        </fieldset>
        <section class="hub-owner-agenda" data-owner-preview tabindex="-1" aria-label="{{ __('showroom.owner_title') }}" hidden>
            <h3 data-owner-name></h3>
            <p>{{ __('showroom.owner_title') }} · {{ __('hub.sample') }}</p>
            @foreach(['salon' => ['Kiss Anna', 'Tóth Eszter'], 'barber' => ['Kiss Bence', 'Molnár Gergő'], 'nails' => ['Papp Réka', 'Farkas Lilla']] as $style => $names)
                <ol data-world-only="{{ $style }}">
                    <li><time>08:00</time> {{ $names[0] }}</li>
                    <li class="hub-sample-slot"><small>{{ __('showroom.sample_time') }}</small><time data-agenda-time>11:00</time> {{ __('showroom.agenda_service.'.$style) }}
                        <span class="sample-details">{{ $samples[$style]['details'] }}</span>
                    </li>
                    <li><time>16:30</time> {{ $names[1] }}</li>
                </ol>
            @endforeach
            <a href="#sample-times">{{ __('booking.would_you_like_another_time') }}</a>
        </section><div class="hub-browser-bar"><span class="hub-browser-dots" aria-hidden="true">● ● ●</span><span aria-live="polite"><span data-preview-slug>szalonod</span>.szalon.pro</span></div><div class="hub-browser-page"><span class="hub-preview-monogram" data-preview-monogram>S</span><span class="hub-preview-name" data-preview-name>{{ __('hub.identity.default_salon') }}</span><p class="hub-preview-kicker">{{ __('hub.identity.preview_eyebrow') }}</p><h3 data-preview-title>{{ __('hub.identity.preview_title_salon') }}</h3><a class="hub-preview-button" href="{{ $guestLinks['salon'] }}" data-selected-demo>{{ __('hub.identity.book') }} <x-icon name="arrow-right" /></a><span class="hub-preview-photo" aria-hidden="true"></span></div></div>
    </section>

    <section class="hub-worlds hub-section" id="szakagak"><div class="hub-wrap"><p class="eyebrow">{{ __('showroom.demos') }}</p><h2>{{ __('hub.worlds.title') }}</h2>
        <div class="showroom-cards" data-world-cards>
            @foreach($profiles as $style => $label)
                <article class="profile-{{ $style }}" data-world-card="{{ $style }}" @if($style === 'salon') data-active @endif>
                    <button type="button" class="hub-card-select" aria-expanded="{{ $style === 'salon' ? 'true' : 'false' }}" aria-label="{{ $label }}" data-card-select><span>{{ $label }}</span></button>
                    <div class="hub-card-copy"><p class="eyebrow">{{ $label }}</p><h3>{{ __('showroom.'.$style.'_name') }}</h3><p>{{ __('hub.worlds.'.$style) }}</p>@if(isset($guestLinks[$style]))<a class="button" href="{{ $guestLinks[$style] }}">{{ __('showroom.guest') }} <x-icon name="arrow-right" /></a><a class="hub-text-action" href="{{ $style === 'salon' ? route('login').'#demo-access' : $ownerLinks[$style] }}">{{ __('showroom.owner') }} <x-icon name="arrow-right" /></a>@endif</div>
                </article>
            @endforeach
        </div>
    </div></section>

    <section class="hub-market hub-section"><div class="hub-wrap hub-market-grid"><div><p class="eyebrow">{{ __('hub.market.eyebrow') }}</p><h2>{{ __('hub.market.title') }}</h2><p>{{ __('hub.market.lead') }}</p></div><div class="hub-market-stack" aria-hidden="true"><span></span><span></span><span></span><strong><b data-preview-monogram>S</b><span><span data-preview-slug>szalonod</span>.szalon.pro</span></strong><span></span><span></span></div></div></section>

    <section class="hub-wrap hub-section hub-owner" id="tulajdonos"><p class="eyebrow">{{ __('showroom.owner') }}</p><h2>{{ __('hub.owner.title') }}</h2><div class="showroom-screens">
        <div class="hub-owner-phone"><a class="hub-shot" href="{{ asset('assets/hub-admin-03/owner-today.webp') }}">@include('components.hub-screenshot', ['shot' => 'owner-today', 'alt' => __('showroom.today')])</a></div>
        <article class="hub-owner-mail"><span aria-hidden="true">✉</span><h3>{{ __('hub.owner.mail') }}</h3><p>{{ __('hub.day.inbox') }}</p><a class="hub-shot" href="{{ asset('assets/hub-admin-03/owner-booking.webp') }}">@include('components.hub-screenshot', ['shot' => 'owner-booking', 'alt' => __('showroom.detail')])</a></article>
        <article class="hub-owner-manage"><span aria-hidden="true">↗</span><h3>{{ __('hub.owner.manage') }}</h3><p>{{ __('hub.day.manage') }}</p></article>
        <article class="hub-owner-theme"><h3>{{ __('hub.owner.theme') }}</h3><p>{{ __('hub.owner.theme_detail') }}</p><div class="hub-swatches" data-world-picker>@foreach($profiles as $style => $label)<label class="profile-{{ $style }}"><input type="radio" name="tile-world" value="{{ $style }}" @checked($style === 'salon')><span>{{ $label }}</span></label>@endforeach</div><a class="hub-shot" href="{{ asset('assets/hub-admin-03/owner-settings.webp') }}">@include('components.hub-screenshot', ['shot' => 'owner-settings', 'alt' => __('showroom.appearance')])</a></article>
        <article class="hub-owner-calendar"><span aria-hidden="true">▦</span><h3>{{ __('site.google_naptar_szinkron') }}</h3><p>{{ __('hub.owner.calendar') }}</p></article>
    </div></section>

    <section class="hub-pricing-band hub-section" id="arak"><div class="hub-wrap hub-pricing"><div><p class="eyebrow">{{ __('site.arak') }}</p><h2>{{ __('hub.pricing.title') }}</h2><p class="hub-amount">4 900 Ft</p><p>{{ __('hub.pricing.month') }}</p><ul role="list">@foreach([__('site.online_foglalooldal_sajat_arculattal'), __('hub.admin'), __('site.google_naptar_szinkron'), __('site.e_mail_ertesitesek')] as $item)<li><span aria-hidden="true">✓</span> {{ $item }}</li>@endforeach</ul><p class="hub-terms">{{ __('site.nincs_husegido_30_napos_felmondassal_barmikor_lemondhato') }} <a href="https://szoftlab.hu/aszf">{{ __('site.reszletek_az_aszf_ben') }}</a></p></div><div class="hub-pricing-steps"><ol>@foreach(['request','address','details'] as $index=>$step)<li><span>{{ $index+1 }}</span><p>{{ __('hub.pricing.'.$step) }}</p></li>@endforeach</ol>@if(config('salon.trial_requests') && app(\App\Services\TenantContext::class)->isCentralHost())<a class="button" href="#megrendeles">{{ __('hub.pricing.order') }} <x-icon name="arrow-right" /></a>@else<a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('pricing') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>@endif</div></div></section>

    @if(config('salon.trial_requests') && app(\App\Services\TenantContext::class)->isCentralHost())
        @include('public.trial-form')
    @endif
    @include('public.demo-start-faq', ['hideDemoStart' => true])

    <section class="hub-contact" id="kapcsolat"><div class="hub-wrap hub-section"><p class="eyebrow">{{ __('site.nezd_meg_hogyan_illene_hozzad') }}</p><h2>{{ __('hub.close.title') }}</h2><div class="hub-contact-actions"><a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('contact') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a><a class="hub-text-action" href="#szakagak">{{ __('site.elobb_kiprobalom_a_demokat') }} <x-icon name="arrow-right" /></a></div><small>{{ __('site.a_bemutatoban_szereplo_szalonok_vendegek_es_foglalasok_mintaadatok_kerju') }}</small></div></section>
</div>
