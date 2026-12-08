@php($imageBase = asset('assets/hub-admin-03/'.$shot))
<img src="{{ $imageBase }}.webp"
     srcset="{{ $imageBase }}-480.webp 480w, {{ $imageBase }}-800.webp 800w, {{ $imageBase }}.webp 1170w"
     sizes="(max-width:767px) 60vw, 306px" width="1170" height="2532" loading="lazy" alt="{{ $alt }}">
