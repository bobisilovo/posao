<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WorkSite;

class WorkSitePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role->isStaff();
    }

    public function view(User $actor, WorkSite $workSite): bool
    {
        return $this->canManage($actor, $workSite);
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::SuperAdmin
            || ($actor->role->isStaff() && $actor->institution_id !== null);
    }

    public function update(User $actor, WorkSite $workSite): bool
    {
        return $this->canManage($actor, $workSite);
    }

    public function delete(User $actor, WorkSite $workSite): bool
    {
        return $this->canManage($actor, $workSite);
    }

    private function canManage(User $actor, WorkSite $workSite): bool
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        return $actor->role->isStaff()
            && $actor->institution_id !== null
            && $actor->institution_id === $workSite->institution_id;
    }
}
