<?php

namespace App\Policies;

use App\Enums\AbsenceStatus;
use App\Enums\UserRole;
use App\Models\Absence;
use App\Models\User;

class AbsencePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role->isStaff() || $actor->role === UserRole::Employee;
    }

    public function view(User $actor, Absence $absence): bool
    {
        if ($actor->is($absence->user) || $actor->role === UserRole::SuperAdmin) {
            return true;
        }

        return $actor->role->isStaff() && $this->sharesInstitution($actor, $absence);
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::Employee && $actor->institution_id !== null;
    }

    public function update(User $actor, Absence $absence): bool
    {
        return $this->canReview($actor, $absence);
    }

    public function approve(User $actor, Absence $absence): bool
    {
        return $this->canReview($actor, $absence);
    }

    public function reject(User $actor, Absence $absence): bool
    {
        return $this->canReview($actor, $absence);
    }

    public function delete(User $actor, Absence $absence): bool
    {
        return $actor->is($absence->user) && $absence->status === AbsenceStatus::Pending;
    }

    private function canReview(User $actor, Absence $absence): bool
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        return $actor->role->isStaff() && $this->sharesInstitution($actor, $absence);
    }

    private function sharesInstitution(User $actor, Absence $absence): bool
    {
        return $actor->institution_id !== null && $actor->institution_id === $absence->institution_id;
    }
}
