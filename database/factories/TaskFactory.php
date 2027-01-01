<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assigned_to_id' => User::factory()->employee(),
            'institution_id' => fn (array $attributes): int => User::query()->findOrFail($attributes['assigned_to_id'])->institution_id,
            'created_by_id' => null,
            'title' => Str::title(fake()->words(3, true)),
            'description' => fake()->optional()->paragraph(),
            'due_date' => fake()->optional()->dateTimeBetween('now', '+2 weeks')?->format('Y-m-d'),
            'status' => TaskStatus::Open,
            'completed_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Task $task): void {
            if ($task->assigned_to_id !== null
                && ! $task->assignees()->whereKey($task->assigned_to_id)->exists()) {
                $task->assignees()->attach($task->assigned_to_id);
            }
        });
    }

    public function forEmployee(User $employee): static
    {
        return $this->state(fn (array $attributes): array => [
            'assigned_to_id' => $employee->getKey(),
            'institution_id' => $employee->institution_id,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TaskStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}
