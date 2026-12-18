<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;

class InstitutionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === UserRole::SuperAdmin;
    }

    public function view(User $actor, Institution $institution): bool
    {
        return $actor->role === UserRole::SuperAdmin;
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::SuperAdmin;
    }

    public function update(User $actor, Institution $institution): bool
    {
        return $actor->role === UserRole::SuperAdmin;
    }

    public function delete(User $actor, Institution $institution): bool
    {
        return $actor->role === UserRole::SuperAdmin
            && $institution->users()->doesntExist();
    }
}
