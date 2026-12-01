<aside class="showroom-bar" data-demo-navigation aria-label="{{ __('site.szalonpro_bemutato_68496') }}">
    <div class="showroom-bar-inner">
        <details class="showroom-switch"><summary aria-controls="demo-navigation">{{ __('showroom.demo') }} · {{ $demoStyleLabel }}</summary>
            <div id="demo-navigation" class="showroom-switch-panel">
                <a href="{{ $demoMarketingUrl }}">SzalonPRO</a>
                <p>{{ __('site.most_ezt_nezed') }} {{ $demoStyleLabel }} {{ __('site.bemutato_8d81f') }}</p>
                @if(count($demoGuestUrls) === 3)
                    <nav class="demo-style-nav" aria-label="{{ __('site.szakagi_demo_kivalasztasa') }}">
                    @foreach($demoGuestUrls as $style => $url)
                        <a href="{{ $url }}" @if($brand['theme'] === $style) aria-current="page" @endif>
                            @include('components.showroom-photo', ['theme' => $style, 'photo' => 'hero', 'sizes' => '96px', 'eager' => true])
                            <span>{{ __('site.'.['salon'=>'fodraszat','barber'=>'barber','nails'=>'kormos'][$style]) }}</span>
                        </a>
                    @endforeach
                    </nav>
                @endif
                @if($demoAccessAvailable)
                    @include('components.demo-entry', ['showHint' => false])
                @else
                    <a href="{{ route('admin.today') }}">{{ __('site.admin_bemutato') }}{{ $demoStyleLabel }})</a>
                @endif
            </div>
        </details>
        @if(request()->routeIs('booking.*'))<a class="compact-demo-back" href="{{ $demoGuestHomeUrl }}">{{ __('site.vissza_a_bemutatohoz') }}</a>@endif
        @if($isShowroomBooking && count($salon->languages()) > 1)
            <details class="booking-language"><summary>{{ strtoupper(app()->getLocale()) }}</summary>
                @include('components.language-switcher')
            </details>
        @endif
        <a class="demo-sales-link" href="{{ $demoSalesContactUrl }}">{{ __('site.sajat_szalont_szeretnek') }}</a>
    </div>
</aside>
