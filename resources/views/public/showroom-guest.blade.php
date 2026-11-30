@php($theme = $brand['theme'])
<section class="atelier-hero">
    <div class="atelier-title">
        <p class="atelier-kicker">{{ $brand['eyebrow'] }}</p>
        <h1>{{ __('showroom.'.$theme.'_title') }}</h1>
        <p>{{ __('showroom.'.$theme.'_about') }}</p>
        <a class="atelier-action" href="{{ route('booking.form') }}">{{ $brand['cta_label'] }} <span aria-hidden="true">↗</span></a>
    </div>
    <figure>@include('components.showroom-photo', ['photo' => 'hero', 'sizes' => '(max-width: 700px) 100vw, 60vw', 'alt' => __('showroom.'.$theme.'_photos.0'), 'priority' => true])</figure>
</section>
@if($theme === 'barber')
    <div class="atelier-marquee" aria-hidden="true"><div>@for($i = 0; $i < 6; $i++)<span>{{ __('showroom.marquee') }} · </span>@endfor</div></div>
@endif
@if($theme === 'nails')
    <fieldset class="atelier-palette"><legend>{{ __('showroom.palette') }}</legend>
        @foreach(['berry','mint','peach','lilac'] as $shade)
            <label><input type="radio" name="polish" value="{{ $shade }}" @checked($loop->first)><span>{{ __('showroom.'.$shade) }}</span></label>
        @endforeach
    </fieldset>
@endif
@if($theme !== 'barber')
    @include('components.showroom-studio')
@endif
@if($theme === 'nails') @include('components.showroom-gallery') @endif
<section class="atelier-section" id="szolgaltatasok">
    <p class="atelier-kicker">{{ __('showroom.menu') }}</p><h2>{{ $brand['content']['services_heading'] }}</h2>
    <div class="atelier-menu">@forelse($services as $service)
        <article>
            @if($theme !== 'barber') @include('components.showroom-photo', ['photo'=>'service-'.($loop->index % 3 + 1),'sizes'=>'(max-width: 700px) 100px, 200px']) @endif
            <div><h3>{{ $service->name }}</h3>@if($service->description && !Str::startsWith($service->description,'Bemutató szolgáltatás'))<p>{{ $service->description }}</p>@endif</div>
            <div class="atelier-price"><strong>@include('components.price', ['amount'=>$service->price,'kind'=>$service->price_kind])</strong><small>{{ $service->duration_minutes }} {{ __('site.perc') }}</small></div>
            <a aria-label="{{ $service->name }} {{ __('site.foglalasa') }}" href="{{ route('booking.form',['service_id'=>$service->id]) }}">{{ __('showroom.book') }} ↗</a>
        </article>
    @empty <p>{{ $brand['content']['services_empty'] }}</p>@endforelse</div>
</section>
@if($theme === 'nails') @include('public.home-journey') @endif
@if($brand['show_team'] && $staff->isNotEmpty())
<section class="team-section atelier-section"><p class="atelier-kicker">{{ $brand['content']['team_eyebrow'] }}</p><h2>{{ __('showroom.'.$theme.'_team') }}</h2>
    <div class="atelier-team">@foreach($staff as $person)
        <article>@include('components.showroom-photo', ['photo'=>'gallery-'.($loop->index % 4 + 1),'sizes'=>'(max-width: 700px) 140px, 260px'])
            <div><h3>{{ $person->name }}</h3><p>{{ Str::before($person->title ?? '', ' ·') }}</p>
                <a href="{{ route('booking.form',['staff_id'=>$person->id]) }}">{{ $brand['content']['team_booking'] }} ↗</a>
            </div>
        </article>
    @endforeach</div>
</section>
@endif
@if($theme === 'barber') @include('components.showroom-studio') @endif
@if($theme !== 'nails')
    @include('public.home-journey')
    @include('components.showroom-gallery')
@endif
@include('public.home-contact')
@include('public.home-system')
