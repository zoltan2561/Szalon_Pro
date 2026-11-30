<?php

namespace App\Services;

use App\Models\Salon;

class Branding
{
    public function preset(string $key): array
    {
        $presets = config('branding.presets');
        $key = isset($presets[$key]) ? $key : 'salon';

        return (__('presets')[$key] ?? []) + $presets[$key];
    }

    public function appearanceForStorage(Salon $salon, array $appearance): array
    {
        $stored = array_replace($this->preset($salon->theme)['appearance'], $salon->appearance ?? []);
        $displayed = $this->forSalon($salon);
        foreach (['eyebrow', 'cta_label'] as $key) {
            if ($appearance[$key] === $displayed[$key]) {
                $appearance[$key] = $stored[$key];
            }
        }

        return $appearance;
    }

    public function forSalon(Salon $salon): array
    {
        $preset = $this->preset($salon->theme);
        $appearance = array_replace($preset['appearance'], $salon->appearance ?? []);
        if (($appearance['cta_label'] ?? '') === $preset['appearance']['cta_label']) {
            $appearance['cta_label'] = __('salon.book');
        }
        if (app()->getLocale() !== 'hu' && in_array($appearance['eyebrow'] ?? '', ['Személyes figyelem', $preset['appearance']['eyebrow']], true)) {
            $appearance['eyebrow'] = __('salon.attention');
        }
        $accent = $salon->accent ?: $preset['accent'];
        $showHero = (bool) $salon->hero_image || $salon->demo;

        $studio = collect($salon->gallery ?? [])->first(fn (string $path): bool => $path !== $salon->hero_image);
        $words = preg_split('/\s+/u', trim($salon->name), flags: PREG_SPLIT_NO_EMPTY);
        $monogram = count($words) < 2 ? mb_substr($salon->name, 0, 2) : mb_substr($words[0], 0, 1).mb_substr(end($words), 0, 1);

        return $appearance + [
            'theme' => $salon->theme,
            'label' => $preset['label'],
            'demo_copy' => $preset['demo_copy'],
            'content' => app(PublicContent::class)->forSalon($salon),
            'accent' => $accent,
            'on_accent' => $this->foreground($accent),
            'dark' => $this->luminance((string) ($appearance['paper'] ?? '#FFFFFF')) < 0.18,
            'secondary' => $appearance['secondary'] ?? $appearance['surface'],
            'font' => $salon->font,
            'show_hero' => $showHero,
            'hero' => $salon->hero_image ? asset('storage/'.$salon->hero_image) : ($salon->demo ? asset('assets/branding/'.$preset['image'].'-hero.webp') : null),
            'hero_mobile' => $salon->hero_image ? asset('storage/'.$salon->hero_image) : ($salon->demo ? asset('assets/branding/'.$preset['image'].'-hero-mobile.webp') : null),
            'studio_path' => $studio,
            'studio' => $studio ? asset('storage/'.$studio) : ($salon->demo ? asset('assets/branding/'.$preset['image'].'-studio.webp') : null),
            'custom_hero' => (bool) $salon->hero_image,
            'logo' => $salon->logo ? asset('storage/'.$salon->logo) : ($salon->demo ? asset('assets/branding/sp-mark.png') : null),
            'monogram' => mb_strtoupper($monogram),
            'custom_logo' => (bool) $salon->logo,
        ];
    }

    /** @return array{salon?: string, barber?: string, nails?: string} */
    public function demoUrls(): array
    {
        $urls = array_filter(array_intersect_key(config('salon.demo_urls'), config('branding.presets')), static fn ($url): bool => is_string($url)
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true));

        return count($urls) === count(array_unique($urls)) ? $urls : [];
    }

    public function demoSalesContactUrl(): ?string
    {
        return app(DemoJourney::class)->contact('navigation');
    }

    public function demoMarketingUrl(): string
    {
        return preg_replace('/[?#].*$/', '', $this->demoUrls()['salon'] ?? route('home'));
    }

    /** @return array{salon?: string, barber?: string, nails?: string} */
    public function demoGuestUrls(): array
    {
        $urls = $this->demoUrls();
        if (isset($urls['salon'])) {
            $urls['salon'] = url()->query($urls['salon'], ['view' => 'guest']);
        }

        return $urls;
    }

    public function foreground(string $background): string
    {
        return $this->contrast($background, '#FFFFFF') >= $this->contrast($background, '#000000') ? '#FFFFFF' : '#000000';
    }

    public function contrast(string $first, string $second): float
    {
        $a = $this->luminance($first);
        $b = $this->luminance($second);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    private function luminance(string $hex): float
    {
        $channels = array_map(function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return $channels[0] * 0.2126 + $channels[1] * 0.7152 + $channels[2] * 0.0722;
    }
}
