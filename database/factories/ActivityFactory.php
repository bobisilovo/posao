<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_id' => null,
            'actor_name' => fake()->name(),
            'institution_id' => null,
            'event' => 'updated',
            'subject_type' => WorkSession::class,
            'subject_id' => null,
            'subject_label' => fake()->sentence(3),
            'changes' => null,
        ];
    }

    public function forActor(User $actor): static
    {
        return $this->state(fn (): array => [
            'actor_id' => $actor->getKey(),
            'actor_name' => $actor->full_name,
        ]);
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (): array => [
            'institution_id' => $institution->getKey(),
        ]);
    }
}
