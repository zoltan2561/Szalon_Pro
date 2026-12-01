@php
    $photoBase = asset("assets/showroom-v171/$theme/$photo");
    $isHero = $photo === 'hero';
    [$photoWidth, $photoHeight] = in_array($theme, ['salon', 'nails'], true)
        ? getimagesize(public_path("assets/showroom-v171/$theme/$photo-800.webp"))
        : [1600, $isHero ? 900 : 1200];
@endphp
<img src="{{ $photoBase }}-800.webp"
     srcset="{{ $photoBase }}-480.webp 480w, {{ $photoBase }}-800.webp 800w, {{ $photoBase }}-1600.webp 1600w"
     sizes="{{ $sizes }}" width="{{ $photoWidth }}" height="{{ $photoHeight }}" alt="{{ $alt ?? '' }}"
     @if($priority ?? false) fetchpriority="high" @else loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" @endif>
