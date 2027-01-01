<?php

namespace Database\Factories;

use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'address' => fake()->address(),
            'latitude' => 44.8123456,
            'longitude' => 20.4612345,
            'radius_meters' => 15,
            'phone' => '+381 60 '.fake()->numerify('### ####'),
            'email' => fake()->safeEmail(),
        ];
    }
}
