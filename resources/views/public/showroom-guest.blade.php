@php
    $theme = $brand['theme'];
    $showroomTeam = $staff->filter(fn ($person) => filled($person->name) && filled($person->title) && filled($person->bio) && $person->name !== 'Szalon munkatársa');
@endphp
<section class="atelier-hero atelier-deep" id="rolunk">
    <div class="atelier-inner atelier-hero-grid">
        <div class="atelier-title">
            <p class="atelier-kicker">{{ $brand['eyebrow'] }}</p>
            @if($theme === 'salon')
                <h1><em>{{ __('showroom.salon_title_emphasis') }}</em> {{ __('showroom.salon_title_rest') }}</h1>
            @else
                <h1>{{ __('showroom.'.$theme.'_title') }}</h1>
            @endif
            <p>{{ __('showroom.'.$theme.'_about') }}</p>
            @if($theme === 'nails')
                <fieldset class="atelier-palette" aria-label="{{ __('showroom.palette') }}">
                    <legend>{{ __('showroom.palette') }}</legend>
                    @foreach(['chrome','aura','jelly','champagne'] as $effect)
                        <label><input type="radio" name="effect" value="{{ $effect }}" @checked($loop->first)><span>{{ __('showroom.'.$effect) }}</span></label>
                    @endforeach
                </fieldset>
            @endif
            <a class="atelier-action" href="{{ route('booking.form') }}">{{ $brand['cta_label'] }} @if($theme === 'salon')<span class="salon-arrow"><x-icon name="arrow-right" /></span>@else<x-icon name="arrow-right" />@endif</a>
        </div>
        <figure>@include('components.showroom-photo', ['photo' => 'hero', 'sizes' => '(max-width: 700px) 100vw, 60vw', 'alt' => __('showroom.'.$theme.'_photos.0'), 'priority' => true])
            @if($theme === 'salon')<figcaption class="salon-availability"><span aria-hidden="true">✦</span> {{ __('showroom.salon_availability') }}</figcaption>@endif
            @if($theme === 'nails')<figcaption class="effect-caption" aria-live="polite">{{ __('showroom.palette') }} · <b data-effect-name>{{ __('showroom.chrome') }}</b></figcaption><span class="nails-sparkle" aria-hidden="true"></span><span class="nails-sparkle" aria-hidden="true"></span><span class="nails-sparkle" aria-hidden="true"></span>@endif
        </figure>
    </div>
</section>
@if($theme === 'barber')
    <div class="atelier-marquee" aria-hidden="true"><div>@for($i = 0; $i < 8; $i++)<span>{{ __('showroom.marquee') }} · </span>@endfor</div></div>
@endif
@if($theme === 'nails') @include('components.showroom-gallery') @endif
<section class="atelier-section" id="szolgaltatasok">
    <div class="atelier-inner">
        <p class="atelier-kicker">{{ __('showroom.menu') }}</p><h2>{{ $brand['content']['services_heading'] }}</h2>
        <div class="atelier-menu">@forelse($services as $service)
            <article>
                @if($theme === 'nails')
                    @include('components.showroom-photo', ['photo' => 'service-'.($loop->index % 3 + 1), 'sizes' => '(max-width: 767px) 100vw, 320px'])
                @else
                    <span class="atelier-index" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                @endif
                <div class="atelier-service-copy"><h3>{{ $service->name }}</h3>
                    @if($service->description && !Str::startsWith($service->description,'Bemutató szolgáltatás'))<p>{{ $service->description }}</p>@endif
                </div>
                <div class="atelier-price"><strong>@include('components.price', ['amount'=>$service->price,'kind'=>$service->price_kind])</strong><small>{{ $service->duration_minutes }} {{ __('site.perc') }}</small></div>
                <a class="atelier-secondary" aria-label="{{ __('showroom.book') }} · {{ $service->name }}" href="{{ route('booking.form',['service_id'=>$service->id]) }}">{{ __('showroom.book') }} <x-icon name="arrow-right" /></a>
            </article>
        @empty <p>{{ $brand['content']['services_empty'] }}</p>@endforelse</div>
    </div>
</section>
@if($brand['show_team'] && $showroomTeam->isNotEmpty())
<section class="team-section atelier-section atelier-deep">
    <div class="atelier-inner"><p class="atelier-kicker">{{ $brand['content']['team_eyebrow'] }}</p><h2>{{ __('showroom.'.$theme.'_team') }}</h2>
        <div class="atelier-team">@foreach($showroomTeam as $person)
            <article>
                <span class="atelier-monogram" aria-hidden="true">{{ Str::of($person->name)->squish()->explode(' ')->take(2)->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))->join('') }}</span>
                <h3>{{ $person->name }}</h3><small>{{ $person->title }}</small><p>{{ Str::before($person->bio, '. ').(Str::contains($person->bio, '. ') ? '.' : '') }}</p>
                <a class="atelier-secondary" aria-label="{{ $brand['content']['team_booking'] }} · {{ $person->name }}" href="{{ route('booking.form',['staff_id'=>$person->id]) }}">{{ $brand['content']['team_booking'] }} <x-icon name="arrow-right" /></a>
            </article>
        @endforeach</div>
    </div>
</section>
@endif
@include('public.home-journey')
@if($theme !== 'nails') @include('components.showroom-gallery') @endif
<section class="atelier-section" id="kapcsolat"><div class="atelier-inner">
    <p class="atelier-kicker">{{ $brand['content']['contact_eyebrow'] }}</p><h2>{{ $brand['content']['contact_heading'] }}</h2>
    <div class="atelier-contact">
        <div><h3>{{ __('showroom.'.$theme.'_name') }}</h3>
            @if($salon->address && $salon->address !== 'Bemutató helyszín – nem valódi szalon')<p>{{ $salon->address }}</p>@else<p>{{ __('showroom.showroom_address') }} · Budapest, Minta köz 4.</p>@endif
            <a href="{{ route('booking.form') }}">{{ $brand['cta_label'] }}</a>
        </div>
        <table><caption>{{ $brand['content']['opening_heading'] }}</caption>
            <tbody>@foreach([1=>'hetfo',2=>'kedd',3=>'szerda',4=>'csutortok',5=>'pentek',6=>'szombat',7=>'vasarnap'] as $day => $key)
                <tr @if(now($salon->timezone)->isoWeekday() === $day) aria-current="date" @endif>
                    <th scope="row">{{ __('site.'.$key) }}</th>
                    <td>{{ collect($salon->opening_hours[$day] ?? [])->map(fn ($range) => $range[0].'–'.$range[1])->join(', ') ?: $brand['content']['opening_closed'] }}</td>
                </tr>
            @endforeach</tbody>
        </table>
    </div>
</div></section>
@include('public.home-system')
