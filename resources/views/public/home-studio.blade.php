<section class="studio-section wrap {{ $brand['studio'] ? '' : 'studio-without-image' }}" id="rolunk">
    @if($brand['studio'])<div class="studio-image">
        <img src="{{ $brand['studio'] }}" @if($srcset = app(\App\Services\ResponsiveSalonImages::class)->srcset($brand['studio_path'])) srcset="{{ $srcset }}" sizes="(max-width: 640px) 100vw, 50vw" @endif alt="{{ $salon->name }} {{ __('site.reszletkep') }}" width="800" height="500" loading="lazy">
        @if($salon->demo && !$brand['studio_path'])<small>{{ __('site.ai_generalt_bemutato_reszletkep') }}</small>@endif
    </div>@endif
    <div class="studio-copy">
        <p class="eyebrow">{{ $brand['content']['studio_eyebrow'] }}</p>
        @if($salon->demo)
            <h2>{{ $brand['content']['studio_heading'] }}</h2>
            <p>{{ $brand['content']['studio_text'] }}</p>
        @else
            <h2>@if(!empty($salon->content['studio_heading'])){{ $brand['content']['studio_heading'] }}@else{{ __('site.rolad_szol') }}<br>{{ __('site.a_reszletekig') }}@endif</h2>
            <p class="preserve">{{ $brand['content']['studio_text'] }}</p>
        @endif
        <a class="text-link" href="{{ route('booking.form') }}">{{ $brand['content']['studio_booking'] }} <x-icon name="arrow-right" /></a>
    </div>
</section>
