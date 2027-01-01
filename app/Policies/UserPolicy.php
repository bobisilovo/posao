<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role->isStaff();
    }

    public function view(User $actor, User $target): bool
    {
        if ($actor->is($target) || $actor->role === UserRole::SuperAdmin) {
            return true;
        }

        return $actor->role->isStaff() && $this->sharesInstitution($actor, $target);
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::SuperAdmin, UserRole::Admin, UserRole::Director], true)
            && ($actor->role === UserRole::SuperAdmin || $actor->institution_id !== null);
    }

    public function update(User $actor, User $target): bool
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        if ($actor->role === UserRole::Admin) {
            if ($actor->is($target)) {
                return true;
            }

            return $target->role !== UserRole::SuperAdmin && $this->sharesInstitution($actor, $target);
        }

        // Directors may maintain employee accounts in their own company.
        if ($actor->role === UserRole::Director) {
            return $target->role === UserRole::Employee
                && $this->sharesInstitution($actor, $target);
        }

        return false;
    }

    public function delete(User $actor, User $target): bool
    {
        if ($actor->is($target) || $target->hasWorkSessions()) {
            return false;
        }

        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        return $actor->role === UserRole::Admin
            && $target->role !== UserRole::SuperAdmin
            && $this->sharesInstitution($actor, $target);
    }

    private function sharesInstitution(User $actor, User $target): bool
    {
        return $actor->institution_id !== null && $actor->institution_id === $target->institution_id;
    }
}
