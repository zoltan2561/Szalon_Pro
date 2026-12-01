<svg xmlns="http://www.w3.org/2000/svg" width="105mm" height="148mm" viewBox="0 0 600 846">
    <title>{{ $name }} · {{ __('workspace.foglalasi_link') }}</title>
    <rect width="600" height="846" fill="white"/>
    <g fill="#243b31" text-anchor="middle" font-family="sans-serif">
        <text x="300" y="130" font-size="{{ min(34, 840 / max(1, mb_strlen($name))) }}">{{ $name }}</text>
        <text x="300" y="686" font-size="26">{{ __('site.foglalas') }}</text>
    </g>
    {!! $qr !!}
</svg>
