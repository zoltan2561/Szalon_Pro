@php
    $brand = app(\App\Services\Branding::class)->forSalon($salon);
    $contact = implode(' · ', array_filter([$salon->phone, $salon->email]));
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="ltr"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $salon->name)</title>
    <style>a{color:#314f42;text-underline-offset:3px}</style>
</head>
<body style="margin:0;background:#f3f3ef;color:#26332e;font:16px/1.6 Arial,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:16px 8px">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border-radius:16px;border-top:5px solid {{ $brand['accent'] }}">
        <tr><td style="padding:24px 20px 0;font:600 18px/1.4 Arial,sans-serif">
            @if($brand['logo'])<img src="{{ $brand['logo'] }}" alt="" width="44" height="44" style="vertical-align:middle;object-fit:contain;margin-right:8px">
            @else<span style="display:inline-block;background:{{ $brand['accent'] }};color:{{ $brand['on_accent'] }};padding:7px;border-radius:8px;margin-right:6px">{{ $brand['monogram'] }}</span>@endif
            {{ $salon->name }}
        </td></tr>
        <tr><td style="padding:4px 20px 18px;font:16px/1.6 Arial,sans-serif;overflow-wrap:anywhere">@yield('content')</td></tr>
        @if($contact)<tr><td style="border-top:1px solid #deded8;padding:14px 20px;font:14px/1.6 Arial,sans-serif">{{ $contact }}</td></tr>@endif
    </table>
</td></tr></table>
</body></html>

