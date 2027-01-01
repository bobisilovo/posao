<?php

namespace App\Actions\Absences;

use App\Enums\AbsenceStatus;
use App\Models\Absence;
use App\Models\User;
use App\Notifications\AbsenceDecidedNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ApproveAbsence
{
    /**
     * @throws ValidationException
     */
    public function handle(Absence $absence, User $reviewer, ?string $note = null): Absence
    {
        Gate::forUser($reviewer)->authorize('approve', $absence);

        if ($absence->status !== AbsenceStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => __('admin.absences.errors.not_pending'),
            ]);
        }

        $absence->forceFill([
            'status' => AbsenceStatus::Approved,
            'reviewed_by_id' => $reviewer->getKey(),
            'reviewed_at' => now(),
            'review_note' => filled($note) ? trim((string) $note) : null,
        ])->save();

        $absence->user?->notify(new AbsenceDecidedNotification($absence->getKey(), true, $absence->review_note));

        return $absence->refresh();
    }
}
