<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->optional()->numerify('060#######'),
            'address' => fake()->optional()->address(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::User,
            'institution_id' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address is unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::SuperAdmin,
            'institution_id' => null,
        ]);
    }

    public function admin(Institution|InstitutionFactory|null $institution = null): static
    {
        return $this->staff(UserRole::Admin, $institution);
    }

    public function director(Institution|InstitutionFactory|null $institution = null): static
    {
        return $this->staff(UserRole::Director, $institution);
    }

    public function employee(Institution|InstitutionFactory|null $institution = null): static
    {
        return $this->staff(UserRole::Employee, $institution);
    }

    public function staff(UserRole $role, Institution|InstitutionFactory|null $institution = null): static
    {
        return $this->state(function (array $attributes) use ($role, $institution): array {
            $resolvedInstitution = match (true) {
                $institution instanceof Institution => $institution,
                $institution instanceof InstitutionFactory => $institution->create(),
                default => Institution::factory()->create(),
            };

            return [
                'role' => $role,
                'institution_id' => $resolvedInstitution->getKey(),
            ];
        });
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes) => [
            'institution_id' => $institution->getKey(),
        ]);
    }
}
