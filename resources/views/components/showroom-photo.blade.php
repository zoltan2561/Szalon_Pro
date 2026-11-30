@php
    $photoBase = asset("assets/showroom/$theme/$photo");
    $isHero = $photo === 'hero';
@endphp
<img src="{{ $photoBase }}-800.webp"
     srcset="{{ $photoBase }}-480.webp 480w, {{ $photoBase }}-800.webp 800w, {{ $photoBase }}-1600.webp 1600w"
     sizes="{{ $sizes }}" width="1600" height="{{ $isHero ? 900 : 1200 }}" alt="{{ $alt ?? '' }}"
     @if($priority ?? false) fetchpriority="high" @else loading="lazy" @endif>
