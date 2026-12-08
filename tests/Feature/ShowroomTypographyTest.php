<?php

namespace Tests\Feature;

use Tests\TestCase;

class ShowroomTypographyTest extends TestCase
{
    public function test_showroom_styles_use_the_local_palette_of_typefaces_and_readable_tracking(): void
    {
        $paths = glob(public_path('showroom*.css'));
        $this->assertNotEmpty($paths);

        foreach ($paths as $path) {
            $css = file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression('/-0?\.055em|Playfair Display|DM Sans|Gloock|Nunito/i', $css, basename($path));
        }

        preg_match_all('/@font-face\s*\{([^}]+)\}/', file_get_contents(public_path('showroom-system.css')), $faces);
        $weights = [];
        $localFallbacks = [];
        foreach ($faces[1] as $face) {
            if (preg_match('/src:\s*local\(/', $face)) {
                $this->assertSame(1, preg_match("/font-family:\\s*'([^']+)'/", $face, $family));
                $this->assertSame(1, preg_match("/src:\\s*local\\('([^']+)'\\)/", $face, $source));
                $this->assertMatchesRegularExpression('/size-adjust:\s*[\d.]+%/', $face);
                $localFallbacks[$family[1]] = $source[1];

                continue;
            }
            $this->assertSame(1, preg_match('/font-family:\s*"([^"]+)"/', $face, $family));
            $this->assertSame(1, preg_match('/font-weight:\s*(\d+)/', $face, $weight));
            $this->assertSame(1, preg_match('/url\("(assets\/fonts\/[^"]+\.woff2)"\)/', $face, $source));
            $this->assertFileExists(public_path($source[1]));
            $weights[$family[1]][(int) $weight[1]] = true;
        }
        $this->assertEquals(['Salon display fallback' => 'Georgia', 'Barber display fallback' => 'Arial Bold'], $localFallbacks);
        $expected = ['Barlow' => [400, 500, 600], 'Jost' => [300, 400, 500], 'Cormorant Garamond' => [500, 600], 'Barlow Condensed' => [700]];
        foreach ($expected as $family => $required) {
            $this->assertEqualsCanonicalizing($required, array_keys($weights[$family] ?? []), $family);
        }
    }
}
