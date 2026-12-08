@if($brand['show_gallery'])
<section class="atelier-section atelier-gallery-section"><div class="atelier-inner">
    <p class="atelier-kicker">{{ __('showroom.gallery') }}</p><h2>{{ __('showroom.'.$theme.'_gallery') }}</h2>
    <div class="atelier-gallery">@foreach(range(1,4) as $index)
        @include('components.showroom-photo', ['photo'=>'gallery-'.$index,'sizes'=>$index === 1 && in_array($theme, ['salon', 'nails'], true) ? '(max-width: 767px) 48vw, 40vw' : '(max-width: 767px) 48vw, 25vw','alt'=>__('showroom.'.$theme.'_photos.'.$index)])
    @endforeach</div>
</div></section>
@endif
