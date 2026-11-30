<aside id="demo-navigation" class="demo-navigation" data-demo-navigation aria-label="{{ __('site.szalonpro_bemutato_68496') }}">
    <div class="demo-navigation-inner">
        <a class="demo-navigation-home" href="{{ $demoMarketingUrl }}"><strong>{{ __('site.szalonpro') }}</strong>@if($demoViewer)<span>{{ __('site.vissza_a_szalonpro_fooldalra') }}</span>@endif</a>
        <div class="demo-navigation-industries">
            <p class="demo-navigation-current">{{ __('site.most_ezt_nezed') }} {{ $demoStyleLabel }} {{ __('site.bemutato_8d81f') }}</p>
            @if(count($demoGuestUrls) === 3)
            <nav class="demo-style-nav" aria-label="{{ __('site.szakagi_demo_kivalasztasa') }}">
                @foreach(['salon' => __('site.fodraszat'), 'barber' => __('site.barber'), 'nails' => __('site.kormos')] as $style => $label)
                    <a href="{{ $demoGuestUrls[$style] }}" @if($brand['theme'] === $style) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            @endif
        </div>
        <div class="demo-navigation-actions">
            @if($demoAccessAvailable)
                @include('components.demo-entry', ['label' => __('site.admin_bemutato').$demoStyleLabel.')', 'showHint' => false, 'secondary' => true])
            @else
                <a class="demo-navigation-action" href="{{ route('admin.today') }}">{{ __('site.admin_bemutato') }}{{ $demoStyleLabel }})</a>
            @endif
            @if($demoSalesContactUrl)<a class="demo-navigation-action demo-navigation-contact" href="{{ $demoSalesContactUrl }}">{{ __('site.sajat_szalont_szeretnek') }}</a>@endif
        </div>
    </div>
</aside>
