<section class="hero {{ $brand['show_hero'] ? '' : 'hero-without-image' }}">
    @if($brand['show_hero'])<picture class="hero-picture">@unless($brand['custom_hero'])<source media="(max-width: 640px)" srcset="{{ $brand['hero_mobile'] }}">@endunless<img src="{{ $brand['hero'] }}" @if($srcset = app(\App\Services\ResponsiveSalonImages::class)->srcset($salon->hero_image)) srcset="{{ $srcset }}" sizes="(max-width: 640px) 100vw, {{ $brand['layout'] === 'immersive' ? '100vw' : '55vw' }}" @endif alt="{{ $brand['custom_hero'] ? $salon->name.(' '.__('site.boritokep')) : $brand['label'].(' '.__('site.hangulatkep')) }}" width="1586" height="992" fetchpriority="high"></picture>@endif
    <div class="hero-content wrap"><div class="hero-text"><p class="eyebrow">{{ $brand['eyebrow'] }}</p><h1>{{ $salon->tagline ?: $salon->name }}</h1>@if($salon->demo || $salon->about !== $brand['content']['studio_text'])<p class="hero-copy">{{ $salon->about }}</p>@endif<div class="hero-actions"><a class="button" href="{{ route('booking.form') }}">{{ $brand['cta_label'] }} <x-icon name="arrow-right" /></a><a class="hero-secondary" href="#szolgaltatasok">{{ $brand['content']['hero_services'] }}</a></div><p class="hero-note">{{ $brand['content']['hero_note'] }}</p></div>
        @unless($brand['show_hero'])
            <aside class="salon-visit-card">
                <span class="salon-initials" aria-hidden="true">{{ $brand['monogram'] }}</span>
                <strong>{{ $salon->name }}</strong>
                <p>{{ __('booking.open_today') }} · {{ collect($salon->opening_hours[now($salon->timezone)->isoWeekday()] ?? [])->map(fn ($range) => implode('–', $range))->join(', ') ?: $brand['content']['opening_closed'] }}</p>
                <nav aria-label="{{ __('workspace.szolgaltatasok') }}">
                    @foreach($services->sortByDesc('bookings_count')->take(3) as $service)
                        <a href="{{ route('booking.form', ['service_id' => $service->id]) }}">{{ $service->name }} <x-icon name="arrow-right" /></a>
                    @endforeach
                </nav>
            </aside>
        @endunless
    </div>
    @if($salon->demo && !$brand['custom_hero'])<span class="image-caption">{{ __('site.ai_generalt_hangulatkep') }}</span>@endif
</section>
