@unless($hideDemoStart ?? false)
<section class="demo-start wrap" aria-labelledby="demo-start-title">
    <p class="eyebrow">{{ __('site.sajat_szalonpro') }}</p><h2 id="demo-start-title">{{ __('site.igy_indulsz') }}</h2>
    <ol role="list" class="demo-workflow" data-demo-start>
        <li><span class="demo-workflow-number" aria-hidden="true">1</span><div><h3>{{ __('site.ajanlatot_kersz') }}</h3><p>{{ __('site.ird_meg_milyen_szalonnak_keresel_rendszert') }}</p><a href="{{ app(\App\Services\DemoJourney::class)->contact('start') }}">{{ __('site.ajanlatot_kerek') }} <x-icon name="arrow-right" /></a></div><span class="demo-workflow-arrow" aria-hidden="true"><x-icon name="arrow-right" /></span></li>
        <li><span class="demo-workflow-number" aria-hidden="true">2</span><div><h3>{{ __('site.sajat_aldomaint_kapsz') }}</h3><p>{{ __('site.a_sajat_feluleted_bevezetesi_dij_nelkul_indul_peldaul_a_szalonod_szalon') }}</p></div><span class="demo-workflow-arrow" aria-hidden="true"><x-icon name="arrow-right" /></span></li>
        <li><span class="demo-workflow-number" aria-hidden="true">3</span><div><h3>{{ __('site.feltoltod_a_sajat_adataidat') }}</h3><p>{{ __('site.te_adod_meg_a_szolgaltatasokat_munkatarsakat_es_a_nyitvatartast') }}</p></div></li>
    </ol>
    <p><a href="https://szoftlab.hu/termekek/szalonpro">{{ __('site.reszletek_es_arak') }}</a></p>
</section>
@endunless
<section class="demo-faq wrap" aria-labelledby="demo-faq-title">
    <h2 id="demo-faq-title">{{ __('site.gyakori_kerdesek') }}</h2>
    @if(app()->getLocale() === 'hu')
        <p><a href="https://szoftlab.hu/utmutatok/online-idopontfoglalas-szalonnak">Hogyan válassz online időpontfoglalót a szalonodnak?</a></p>
    @endif
    @foreach(app(\App\Services\DemoJourney::class)->faq() as $question => $answer)
        <details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
    @endforeach
    <p><a href="{{ app(\App\Services\DemoJourney::class)->contact('faq', 'question') }}">{{ __('site.kerdesem_van') }}</a> · <a href="https://szoftlab.hu/aszf">{{ __('site.reszletes_szerzodesi_feltetelek') }}</a></p>
</section>
@php
    $faqSchema = json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => collect(app(\App\Services\DemoJourney::class)->faq())->map(fn ($answer, $question) => ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]])->values()->all()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp
<script type="application/ld+json">{!! $faqSchema !!}</script>
