<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>@yield('title') · {{ $errorSalonName ?? 'SzalonPRO' }}</title><link rel="stylesheet" href="{{ asset('salon.css').'?v='.substr(hash_file('sha256', public_path('salon.css')), 0, 12) }}"></head>
<body class="error-page"><main class="panel"><p class="eyebrow">@yield('code')</p><h1>@yield('title')</h1><p>@yield('message')</p>@yield('action')<p><a href="{{ route('home') }}">{{ __('site.vissza_a_kezdolapra') }}</a></p></main></body>
</html>
