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
    <section class="hub-wrap showroom-stage">
        <div class="stage-copy">
            <p class="eyebrow">{{ __('site.vendegfoglalas_es_szalonkezeles') }}</p>
            <h1>{{ __('showroom.hero') }}</h1>
            <p>{{ __('site.online_idopontfoglalo_es_szalonkezelo_rendszer_fodraszatoknak_barberekne') }}</p>
            <a class="stage-price" href="{{ app(\App\Services\DemoJourney::class)->contact('hero') }}">{{ __('site.4_900_ft_ho_bevezetesi_dij_nelkul') }}</a>
            <fieldset class="stage-picker"><legend>{{ __('showroom.select') }}</legend>
                @foreach($profiles as $style => $label)
                    @if(isset($guestLinks[$style]))
                        <label class="profile-{{ $style }}"><input type="radio" name="preview" value="{{ $style }}" @checked($style === 'salon')><span>{{ $label }}</span></label>
                    @endif
                @endforeach
            </fieldset>
            @foreach($guestLinks as $style => $url)
                <div class="stage-actions preview-{{ $style }}">
                    <a class="button" href="{{ $style === 'salon' ? $demoGuestHomeUrl : $url }}">{{ __('showroom.guest') }} <x-icon name="arrow-right" /></a>
                    @if($style === 'salon' && $demoAccessAvailable)
                        @include('components.demo-entry',['label'=>__('showroom.owner'),'showHint'=>false,'secondary'=>true])
                    @else
                        <a class="button secondary" href="{{ $style === 'salon' ? route('admin.today') : $ownerLinks[$style] }}">{{ __('showroom.owner') }} <x-icon name="arrow-right" /></a>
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

    <section class="hub-band"><div class="hub-wrap hub-section" id="napi-munka">
        <h2>{{ __('showroom.day') }}</h2>
        <ol class="showroom-timeline" role="list">
            @foreach(['inbox'=>'guest-inbox','calendar'=>'day-calendar','confirm'=>'guest-confirm','manage'=>'guest-manage'] as $step=>$image)
                <li>
                    <h3>{{ __('showroom.'.$step) }}</h3>
                    <img src="{{ asset('assets/showroom/'.$image.'.webp') }}" width="390" height="390" loading="lazy" alt="">
                    <p>{{ __('hub.day.'.$step) }}</p>
                </li>
            @endforeach
        </ol>
    </div></section>

    <section class="hub-wrap hub-section" id="szakagak">
        <h2>{{ __('showroom.demos') }}</h2>
        <div class="showroom-cards">
            @foreach($profiles as $style=>$label)
                <article class="profile-{{ $style }}">
                    @include('components.showroom-photo',['theme'=>$style,'photo'=>'hero','sizes'=>'(max-width: 700px) 88vw, 30vw','alt'=>__('showroom.'.$style.'_photos.0')])
                    <div><p class="eyebrow">{{ $label }}</p><h3>{{ __('showroom.'.$style.'_name') }}</h3>
                        @if(isset($guestLinks[$style]))
                            <a class="button" href="{{ $guestLinks[$style] }}">{{ __('showroom.guest') }} <x-icon name="arrow-right" /></a>
                            <a class="hub-text-action" href="{{ $style === 'salon' ? route('login').'#demo-access' : $ownerLinks[$style] }}">{{ __('showroom.owner') }} <x-icon name="arrow-right" /></a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="hub-band"><div class="hub-wrap hub-section" id="sajat-arculat">
        <h2>{{ __('showroom.owner_title') }}</h2>
        <div class="showroom-screens">
            @foreach(['today'=>'today','booking'=>'detail','settings'=>'appearance'] as $image=>$description)
                <img src="{{ asset('assets/showroom/owner-'.$image.'.webp') }}" width="390" height="486" loading="lazy" alt="{{ __('showroom.'.$description) }}">
            @endforeach
        </div>
        @include('components.demo-entry',['label'=>__('site.vendegkezeles_megnyitasa'),'destination'=>'admin.guests','showHint'=>false,'secondary'=>true])
    </div></section>

    <section class="hub-wrap hub-section" id="arak" aria-labelledby="demo-pricing-title">
        <div class="hub-pricing">
            <p class="eyebrow">{{ __('site.arak') }}</p>
            <h2 id="demo-pricing-title">{{ __('site.a_sajat_szalonod_rendszere') }}</h2>
            <p class="hub-amount">{{ __('site.4_900_ft_ho') }}</p>
            <ul role="list">
                @foreach([__('site.online_foglalooldal_sajat_arculattal'), __('hub.admin'), __('site.google_naptar_szinkron'), __('site.e_mail_ertesitesek')] as $item)
                    <li><span aria-hidden="true">✓</span> {{ $item }}</li>
                @endforeach
            </ul>
            <p class="hub-terms">{{ __('site.afa_mentes_ar_alanyi_adomentes') }}<br>{{ __('site.nincs_husegido_30_napos_felmondassal_barmikor_lemondhato') }}
                {{ __('site.bevezetesi_dij_nelkul_a_szerzodes_annak_a_honapnak_a_vegen_szunik_meg_am') }} <a href="https://szoftlab.hu/aszf">{{ __('site.reszletek_az_aszf_ben') }}</a>.</p>
            <a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('pricing') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>
        </div>
    </section>

    @include('public.demo-start-faq')

    <section class="hub-contact" id="kapcsolat" aria-labelledby="demo-contact-title"><div class="hub-wrap hub-section">
        <p class="eyebrow">{{ __('site.nezd_meg_hogyan_illene_hozzad') }}</p>
        <h2 id="demo-contact-title">{{ __('site.a_kovetkezo_bemutato') }} {{ __('site.szoljon_a_te_szalonodrol') }}</h2>
        <p>{{ __('site.ird_meg_milyen_szakagban_dolgozol_egyedul_vagy_csapattal_es_mire_szeretn') }}</p>
        <div class="hub-contact-actions">
            <a class="button" href="{{ app(\App\Services\DemoJourney::class)->contact('contact') }}">{{ __('site.sajat_szalont_szeretnek') }} <x-icon name="arrow-right" /></a>
            <a class="button secondary" href="#szakagak">{{ __('site.elobb_kiprobalom_a_demokat') }}</a>
        </div>
        <small>{{ __('site.a_bemutatoban_szereplo_szalonok_vendegek_es_foglalasok_mintaadatok_kerju') }}</small>
    </div></section>
</div>
