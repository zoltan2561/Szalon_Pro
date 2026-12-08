<?php

namespace Database\Factories;

use App\Models\TrialRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrialRequest>
 */
class TrialRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(), 'email' => fake()->unique()->safeEmail(), 'slug' => fake()->unique()->lexify('salon???????'), 'theme' => 'salon', 'consented_at' => now(),
        ];
    }
}
