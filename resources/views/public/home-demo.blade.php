@php
    $profiles = ['salon' => __('site.fodraszat'), 'barber' => __('site.barber'), 'nails' => __('site.kormos')];
    $ownerLinks = array_map(
        static fn (string $url): string => \Illuminate\Support\Uri::of($url)
            ->withPath(route('login', absolute: false))->replaceQuery([])->withFragment('demo-access')->toString(),
        $demoUrls
    );
    $guestLinks = $demoGuestUrls + ['salon' => $demoGuestHomeUrl];
@endphp
<div class="showroom-hub" data-demo-hub>
    <section class="showroom-stage">
        <div class="stage-copy">
            <h1>{{ __('showroom.hero') }}</h1>
            <p>{{ __('site.online_idopontfoglalo_es_szalonkezelo_rendszer_fodraszatoknak_barberekne') }}</p>
            <a class="stage-price" href="{{ app(\App\Services\DemoJourney::class)->contact('hero') }}">{{ __('site.4_900_ft_ho_bevezetesi_dij_nelkul') }}</a>
            <fieldset class="stage-picker"><legend>{{ __('showroom.select') }}</legend>
                @foreach($profiles as $style => $label)
                    @if(isset($guestLinks[$style]))
                        <label><input type="radio" name="preview" value="{{ $style }}" @checked($loop->first)><span>{{ $label }}</span></label>
                    @endif
                @endforeach
            </fieldset>
            @foreach($guestLinks as $style => $url)
                <div class="stage-actions preview-{{ $style }}">
                    <a class="atelier-action" href="{{ $style === 'salon' ? $demoGuestHomeUrl : $url }}">{{ __('showroom.guest') }} ↗</a>
                    @if($style === 'salon' && $demoAccessAvailable)
                        @include('components.demo-entry',['label'=>__('showroom.owner'),'showHint'=>false])
                    @else
                        <a href="{{ $style === 'salon' ? route('admin.today') : $ownerLinks[$style] }}">{{ __('showroom.owner') }} →</a>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="stage-device">
            @foreach($guestLinks as $style => $url)
                <img class="preview-{{ $style }}" src="{{ asset('assets/showroom/guest-'.$style.'.webp') }}" width="390" height="780" alt="{{ $profiles[$style] }} · {{ __('site.foglalas') }}" @if($style === 'salon') fetchpriority="high" @else loading="lazy" @endif>
            @endforeach
        </div>
    </section>
    <section class="atelier-section" id="napi-munka">
        <h2>{{ __('showroom.day') }}</h2>
        <ol class="showroom-timeline">
            @foreach(['inbox'=>'guest-inbox','calendar'=>'owner-today','confirm'=>'guest-confirm','manage'=>'guest-manage','waitlist'=>'guest-waitlist'] as $step=>$image)
                <li><img src="{{ asset('assets/showroom/'.$image.'.webp') }}" width="390" height="780" loading="lazy" alt=""><h3>{{ __('showroom.'.$step) }}</h3></li>
            @endforeach
        </ol>
    </section>
    <section class="atelier-section" id="szakagak">
        <h2>{{ __('showroom.demos') }}</h2>
        <div class="showroom-cards">
            @foreach($profiles as $style=>$label)
                <article class="profile-{{ $style }}">
                    @include('components.showroom-photo',['theme'=>$style,'photo'=>'hero','sizes'=>'(max-width: 700px) 88vw, 30vw'])
                    <div><p>{{ $label }}</p><h3>{{ __('showroom.'.$style.'_name') }}</h3>
                    @if(isset($guestLinks[$style]))
                        <a href="{{ $guestLinks[$style] }}">{{ __('showroom.guest') }} ↗</a>
                        <a href="{{ $style === 'salon' ? route('login').'#demo-access' : $ownerLinks[$style] }}">{{ __('showroom.owner') }} →</a>
                    @endif</div>
                </article>
            @endforeach
        </div>
    </section>
    <section class="atelier-section" id="sajat-arculat">
        <h2>{{ __('showroom.owner_title') }}</h2>
        <div class="showroom-screens">@foreach(['today'=>'today','booking'=>'detail','settings'=>'appearance'] as $image=>$caption)
            <figure><img src="{{ asset('assets/showroom/owner-'.$image.'.webp') }}" width="390" height="780" loading="lazy" alt=""><figcaption>{{ __('showroom.'.$caption) }}</figcaption></figure>
        @endforeach</div>
        @include('components.demo-entry',['label'=>__('site.vendegkezeles_megnyitasa'),'destination'=>'admin.guests','showHint'=>false])
    </section>
    <section class="demo-pricing wrap" id="arak" aria-labelledby="demo-pricing-title">
        <div class="demo-pricing-summary"><p class="eyebrow">{{ __('site.arak') }}</p><h2 id="demo-pricing-title">{{ __('site.a_sajat_szalonod_rendszere') }}</h2><p class="demo-pricing-amount">{{ __('site.4_900_ft_ho') }}</p><p>{{ __('site.afa_mentes_ar_alanyi_adomentes') }}</p><p>{{ __('site.nincs_husegido_30_napos_felmondassal_barmikor_lemondhato') }}</p><p>{{ __('site.bevezetesi_dij_nelkul_a_szerzodes_annak_a_honapnak_a_vegen_szunik_meg_am') }} <a href="https://szoftlab.hu/aszf">{{ __('site.reszletek_az_aszf_ben') }}</a>.</p><p><a href="https://szoftlab.hu/termekek/szalonpro">{{ __('site.reszletek_es_arak') }}</a></p>@if($demoSalesContactUrl)<a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('pricing') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>@endif</div>
        <div class="demo-pricing-includes"><h3>{{ __('site.mit_tartalmaz') }}</h3><ul><li>{{ __('site.online_foglalooldal_sajat_arculattal') }}</li><li>{{ __('site.admin_mai_nap_naptar_vendegek_foglalasok_szolgaltatasok_csapat_es_munkar') }}</li><li>{{ __('site.google_naptar_szinkron') }}</li><li>{{ __('site.e_mail_ertesitesek') }}</li></ul></div>
    </section>

    @include('public.demo-start-faq')

    <section class="demo-contact" id="kapcsolat" aria-labelledby="demo-contact-title"><div class="wrap"><p class="eyebrow">{{ __('site.nezd_meg_hogyan_illene_hozzad') }}</p><h2 id="demo-contact-title">{{ __('site.a_kovetkezo_bemutato') }}<br>{{ __('site.szoljon_a_te_szalonodrol') }}</h2><p>{{ __('site.ird_meg_milyen_szakagban_dolgozol_egyedul_vagy_csapattal_es_mire_szeretn') }}</p><div class="demo-contact-actions">@if($demoSalesContactUrl)<a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('contact') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>@endif<a class="demo-contact-secondary" href="#szakagak">{{ __('site.elobb_kiprobalom_a_demokat') }}</a></div><p class="demo-disclosure">{{ __('site.a_bemutatoban_szereplo_szalonok_vendegek_es_foglalasok_mintaadatok_kerju') }}</p></div></section>
</div>
