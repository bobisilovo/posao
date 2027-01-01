<?php

namespace App\Actions\WorkSessions;

use App\Enums\WorkSessionStatus;
use App\Models\User;
use App\Models\WorkSession;
use App\Notifications\WorkSessionReviewedNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RejectWorkSession
{
    /**
     * Reject an employee's arrival with a mandatory explanation.
     *
     * @throws ValidationException
     */
    public function handle(WorkSession $workSession, User $reviewer, string $reason): WorkSession
    {
        Gate::forUser($reviewer)->authorize('reject', $workSession);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => __('admin.work_sessions.errors.reason_required'),
            ]);
        }

        if ($workSession->approval_status !== WorkSessionStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => __('admin.work_sessions.errors.not_pending'),
            ]);
        }

        $workSession->forceFill([
            'approval_status' => WorkSessionStatus::Rejected,
            'rejected_by_id' => $reviewer->getKey(),
            'rejected_at' => now(),
            'rejection_reason' => $reason,
            'approved_by_id' => null,
            'approved_at' => null,
        ])->save();

        $workSession->user?->notify(new WorkSessionReviewedNotification($workSession->getKey(), false, $reason));

        return $workSession->refresh();
    }
}
