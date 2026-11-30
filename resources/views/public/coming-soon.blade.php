<!doctype html>
<html lang="hu"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex"><title>Hamarosan nyitunk · {{ $salon->name }}</title>
    <link rel="stylesheet" href="{{ asset('fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('industry.css').'?v='.filemtime(public_path('industry.css')) }}">
</head>
<body class="opening-page" style="--accent:{{ $brand['accent'] }};--on-accent:{{ $brand['on_accent'] }}">
    <main class="opening-card">
        @include('components.salon-mark')
        <p class="opening-name">{{ $salon->name }}</p>
        <h1>Hamarosan nyitunk</h1>
        <p>Az online időpontfoglalást előkészítjük. Nézz vissza hamarosan!</p>
        @if($salon->address)<p>{{ $salon->address }}</p>@endif
        @if($salon->phone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $salon->phone) }}">{{ $salon->phone }}</a>@endif
        @if($salon->email)<a href="mailto:{{ $salon->email }}">{{ $salon->email }}</a>@endif
        <footer><a href="{{ route('login') }}">Munkatársi belépés</a></footer>
    </main>
</body></html>
