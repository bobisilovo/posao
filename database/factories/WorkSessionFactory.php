<?php

namespace Database\Factories;

use App\Enums\WorkActivityStatus;
use App\Enums\WorkSessionStatus;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkSession>
 */
class WorkSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $latitude = fake()->latitude(42.8, 45.2);
        $longitude = fake()->longitude(18.8, 22.5);

        return [
            'user_id' => User::factory()->employee(),
            'institution_id' => fn (array $attributes): int => User::query()->findOrFail($attributes['user_id'])->institution_id,
            'approval_status' => WorkSessionStatus::Pending,
            'activity_status' => WorkActivityStatus::Working,
            'arrived_at' => now()->subMinutes(fake()->numberBetween(5, 180)),
            'activity_changed_at' => now(),
            'activity_periods' => null,
            'arrived_alone' => true,
            'arrived_with' => null,
            'detected_latitude' => $latitude,
            'detected_longitude' => $longitude,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'location_accuracy' => fake()->randomFloat(1, 3, 40),
            'street_offset' => 0,
            'number_offset' => 0,
            'location_adjusted' => false,
            'manual_street' => null,
            'manual_house_number' => null,
        ];
    }

    public function manualLocation(string $street = 'Knez Mihailova', string $houseNumber = '12A'): static
    {
        return $this->state(fn (array $attributes): array => [
            'detected_latitude' => null,
            'detected_longitude' => null,
            'latitude' => null,
            'longitude' => null,
            'location_accuracy' => null,
            'street_offset' => 0,
            'number_offset' => 0,
            'location_adjusted' => false,
            'manual_street' => $street,
            'manual_house_number' => $houseNumber,
        ]);
    }

    public function forEmployee(User $employee): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $employee->getKey(),
            'institution_id' => $employee->institution_id,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'approval_status' => WorkSessionStatus::Pending,
        ]);
    }

    public function approved(?User $reviewer = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'approval_status' => WorkSessionStatus::Approved,
            'approved_by_id' => $reviewer?->getKey(),
            'approved_at' => now(),
            'rejected_by_id' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
        ]);
    }

    public function rejected(?User $reviewer = null, string $reason = 'Lokacija nije odgovarala firmi.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'approval_status' => WorkSessionStatus::Rejected,
            'rejected_by_id' => $reviewer?->getKey(),
            'rejected_at' => now(),
            'rejection_reason' => $reason,
            'approved_by_id' => null,
            'approved_at' => null,
        ]);
    }

    public function finished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'activity_status' => WorkActivityStatus::Finished,
            'finished_at' => now(),
            'activity_changed_at' => now(),
        ]);
    }
}
