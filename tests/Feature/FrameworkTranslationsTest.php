<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class FrameworkTranslationsTest extends TestCase
{
    public function test_translations_preserve_the_framework_message_parameters(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $group) {
            $english = Arr::dot(require lang_path("en/{$group}.php"));

            foreach (['hu', 'uk'] as $language) {
                $translated = Arr::dot(require lang_path("{$language}/{$group}.php"));
                $this->assertEqualsCanonicalizing(array_keys($english), array_keys($translated));
                $expected = [];
                $actual = [];

                foreach ($english as $key => $message) {
                    $expected[$key] = $this->parameters($message);
                    $actual[$key] = $this->parameters($translated[$key]);
                }

                if ($language === 'hu' && $group === 'validation') {
                    // Existing Hungarian form messages omit these details by design.
                    $expected['min.array'] = [':min'];
                    $expected['max.array'] = [':max'];
                    $expected['required_if'] = [':attribute'];
                    $expected['required_with'] = [':attribute'];
                    $expected['uuid'] = [];
                }

                $this->assertSame($expected, $actual, "{$language}/{$group}");
            }
        }
    }

    public function test_validation_errors_address_the_buyer_field_in_each_language(): void
    {
        foreach (['hu', 'en', 'uk'] as $language) {
            app()->setLocale($language);
            $validator = Validator::make(['buyer_name' => 'A'], ['buyer_name' => 'min:2']);
            $message = $validator->errors()->first('buyer_name');

            $this->assertStringContainsString(__('validation.attributes.buyer_name'), $message);
            $this->assertStringContainsString('2', $message);
            $this->assertStringNotContainsString(':attribute', $message);
        }
    }

    /** @return list<string> */
    private function parameters(string $message): array
    {
        preg_match_all('/:[a-z_]+/i', $message, $matches);
        $parameters = array_unique($matches[0]);
        sort($parameters);

        return $parameters;
    }
}
