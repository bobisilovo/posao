<?php

namespace Database\Factories;

use App\Enums\AbsenceStatus;
use App\Enums\AbsenceType;
use App\Models\Absence;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Absence>
 */
class AbsenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = now()->addDays(5)->startOfDay();
        $endDate = $startDate->copy()->addDays(2);

        return [
            'user_id' => User::factory()->employee(),
            'institution_id' => fn (array $attributes): int => User::query()->findOrFail($attributes['user_id'])->institution_id
                ?? Institution::factory()->create()->id,
            'type' => AbsenceType::Annual,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'reason' => fake()->optional()->sentence(),
            'certificate_path' => null,
            'status' => AbsenceStatus::Pending,
            'reviewed_by_id' => null,
            'reviewed_at' => null,
            'review_note' => null,
        ];
    }

    public function forEmployee(User $employee): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $employee->getKey(),
            'institution_id' => $employee->institution_id,
        ]);
    }

    public function sick(string $certificatePath = 'absence-certificates/test-sick-leave.jpg'): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => AbsenceType::Sick,
            'certificate_path' => $certificatePath,
        ]);
    }

    public function approved(?User $reviewer = null, ?string $note = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AbsenceStatus::Approved,
            'reviewed_by_id' => $reviewer?->getKey(),
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);
    }

    public function rejected(?User $reviewer = null, ?string $note = 'Nema dovoljno dana.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AbsenceStatus::Rejected,
            'reviewed_by_id' => $reviewer?->getKey(),
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);
    }
}
