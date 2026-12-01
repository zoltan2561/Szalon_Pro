@php($languageOptions = $languageOptions ?? $salon->languages())
@if(count($languageOptions) > 1)
    <nav class="salon-language-menu" aria-label="{{ __('salon.language') }}">
        @foreach($languageOptions as $code)
            <a lang="{{ $code }}" hreflang="{{ $code }}" href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" @if($code === app()->getLocale()) aria-current="true" @endif>{{ ['hu' => 'Magyar', 'en' => 'English', 'uk' => 'Українська'][$code] }}</a>
        @endforeach
    </nav>
@endif
