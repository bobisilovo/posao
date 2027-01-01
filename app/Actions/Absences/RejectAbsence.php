<?php

namespace App\Actions\Absences;

use App\Enums\AbsenceStatus;
use App\Models\Absence;
use App\Models\User;
use App\Notifications\AbsenceDecidedNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RejectAbsence
{
    /**
     * @throws ValidationException
     */
    public function handle(Absence $absence, User $reviewer, string $reason): Absence
    {
        Gate::forUser($reviewer)->authorize('reject', $absence);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'review_note' => __('admin.absences.errors.reason_required'),
            ]);
        }

        if ($absence->status !== AbsenceStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => __('admin.absences.errors.not_pending'),
            ]);
        }

        $absence->forceFill([
            'status' => AbsenceStatus::Rejected,
            'reviewed_by_id' => $reviewer->getKey(),
            'reviewed_at' => now(),
            'review_note' => $reason,
        ])->save();

        $absence->user?->notify(new AbsenceDecidedNotification($absence->getKey(), false, $reason));

        return $absence->refresh();
    }
}
