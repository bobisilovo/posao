<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\WorkSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkSite>
 */
class WorkSiteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'institution_id' => Institution::factory(),
            'name' => fake()->streetAddress(),
            'address' => fake()->address(),
            'latitude' => 44.8123456,
            'longitude' => 20.4612345,
            'radius_meters' => 15,
            'is_active' => true,
        ];
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => [
            'institution_id' => $institution->getKey(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function coordinates(float $latitude, float $longitude, int $radiusMeters = 15): static
    {
        return $this->state(fn (array $attributes): array => [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius_meters' => $radiusMeters,
        ]);
    }
}
