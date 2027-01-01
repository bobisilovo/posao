<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;

class InstitutionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role->isStaff();
    }

    public function view(User $actor, Institution $institution): bool
    {
        return $this->canManage($actor, $institution);
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::SuperAdmin;
    }

    public function update(User $actor, Institution $institution): bool
    {
        return $this->canManage($actor, $institution);
    }

    public function delete(User $actor, Institution $institution): bool
    {
        return $actor->role === UserRole::SuperAdmin
            && $institution->users()->doesntExist();
    }

    private function canManage(User $actor, Institution $institution): bool
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        return $actor->role->isStaff()
            && $actor->institution_id !== null
            && $actor->institution_id === $institution->getKey();
    }
}
