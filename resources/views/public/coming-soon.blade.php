<!doctype html>
<html lang="{{ app()->getLocale() }}"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    @unless($salon->demo) @include('components.tenant-seo') @endunless
    <meta name="robots" content="noindex"><title>{{ __('site.hamarosan_nyitunk') }} {{ $salon->name }}</title>
    <link rel="stylesheet" href="{{ asset('fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('industry.css').'?v='.filemtime(public_path('industry.css')) }}">
</head>
<body class="opening-page" style="--accent:{{ $brand['accent'] }};--on-accent:{{ $brand['on_accent'] }}">
    <main class="opening-card">
        @include('components.salon-mark')
        @unless($salon->demo) @include('components.language-switcher') @endunless
        <p class="opening-name">{{ $salon->name }}</p>
        <h1>{{ __('site.hamarosan_nyitunk_3bc92') }}</h1>
        <p>{{ __('site.az_online_idopontfoglalast_elokeszitjuk_nezz_vissza_hamarosan') }}</p>
        @if($salon->address)<p>{{ $salon->address }}</p>@endif
        @if($salon->phone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $salon->phone) }}">{{ $salon->phone }}</a>@endif
        @if($salon->email)<a href="mailto:{{ $salon->email }}">{{ $salon->email }}</a>@endif
        <footer><a href="{{ route('login') }}">{{ __('site.munkatarsi_belepes') }}</a></footer>
    </main>
</body></html>
