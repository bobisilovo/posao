<?php

namespace App\Actions\WorkSessions;

use App\Enums\WorkSessionStatus;
use App\Models\User;
use App\Models\WorkSession;
use App\Notifications\WorkSessionReviewedNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ApproveWorkSession
{
    /**
     * Confirm an employee's arrival at work.
     *
     * @throws ValidationException
     */
    public function handle(WorkSession $workSession, User $reviewer): WorkSession
    {
        Gate::forUser($reviewer)->authorize('approve', $workSession);

        if ($workSession->approval_status !== WorkSessionStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => __('admin.work_sessions.errors.not_pending'),
            ]);
        }

        $workSession->forceFill([
            'approval_status' => WorkSessionStatus::Approved,
            'approved_by_id' => $reviewer->getKey(),
            'approved_at' => now(),
            'rejected_by_id' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
        ])->save();

        $workSession->user?->notify(new WorkSessionReviewedNotification($workSession->getKey(), true));

        return $workSession->refresh();
    }
}
