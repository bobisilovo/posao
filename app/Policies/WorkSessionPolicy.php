<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WorkSession;

class WorkSessionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role->isStaff();
    }

    public function view(User $actor, WorkSession $workSession): bool
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        return $actor->role->isStaff() && $this->sharesInstitution($actor, $workSession);
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::Employee && $actor->institution_id !== null;
    }

    public function update(User $actor, WorkSession $workSession): bool
    {
        return $actor->role === UserRole::Employee
            && $workSession->user_id === $actor->getKey();
    }

    public function approve(User $actor, WorkSession $workSession): bool
    {
        return $this->canReview($actor, $workSession);
    }

    public function reject(User $actor, WorkSession $workSession): bool
    {
        return $this->canReview($actor, $workSession);
    }

    public function copy(User $actor, WorkSession $workSession): bool
    {
        return $this->canReview($actor, $workSession);
    }

    public function delete(User $actor, WorkSession $workSession): bool
    {
        return false;
    }

    public function restore(User $actor, WorkSession $workSession): bool
    {
        return false;
    }

    public function forceDelete(User $actor, WorkSession $workSession): bool
    {
        return false;
    }

    private function canReview(User $actor, WorkSession $workSession): bool
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        return $actor->role->isStaff() && $this->sharesInstitution($actor, $workSession);
    }

    private function sharesInstitution(User $actor, WorkSession $workSession): bool
    {
        return $actor->institution_id !== null && $actor->institution_id === $workSession->institution_id;
    }
}
