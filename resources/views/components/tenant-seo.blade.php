@php
    $homeUrl = route('home');
    $canonical = $salon->published && request()->routeIs('booking.form') ? route('booking.form') : $homeUrl;
    $city = preg_match('/^\s*\d{4}\s+([^,]+),/u', (string) $salon->address, $addressParts) ? trim($addressParts[1]) : null;
    $title = implode(' · ', array_filter([$salon->name, $city]));
    $summary = $salon->published
        ? collect([$salon->about, $salon->tagline, $title, __('content.journey_intro'), __('content.journey_service_text')])
        : collect([$title, __('site.az_online_idopontfoglalast_elokeszitjuk_nezz_vissza_hamarosan'), $salon->address, __('site.opening_share_note')]);
    $description = '';
    foreach ($summary->filter()->unique() as $part) {
        $description = trim($description.' '.strip_tags($part));
        if (mb_strlen($description) >= 110) {
            break;
        }
    }
    $description = Str::limit(Str::squish($description), 157, '…', preserveWords: true);
    $image = $brand['hero'];
    if ($salon->hero_image && preg_match('/^r\d+x[a-zA-Z0-9]{40}\.webp$/', basename($salon->hero_image))) {
        $preview = substr($salon->hero_image, 0, -5).'-800.webp';
        if (Storage::disk('public')->exists($preview)) {
            $image = asset('storage/'.$preview);
        }
    }
    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BeautySalon',
        'name' => $salon->name,
        'url' => $homeUrl,
        'image' => $image,
        'telephone' => $salon->phone,
        'address' => $salon->address,
    ]);
@endphp
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="{{ ['hu' => 'hu_HU', 'en' => 'en_US', 'uk' => 'uk_UA'][app()->getLocale()] ?? app()->getLocale() }}">
@if($image)<meta property="og:image" content="{{ $image }}">@endif
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($schema) !!}</script>
