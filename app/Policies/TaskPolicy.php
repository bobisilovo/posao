<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role->isStaff() || $actor->role === UserRole::Employee;
    }

    public function view(User $actor, Task $task): bool
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        if ($task->isAssignedTo($actor)) {
            return true;
        }

        return $actor->role->isStaff() && $this->sharesInstitution($actor, $task);
    }

    public function create(User $actor): bool
    {
        if (! in_array($actor->role, [UserRole::SuperAdmin, UserRole::Admin, UserRole::Director], true)) {
            return false;
        }

        return $actor->role === UserRole::SuperAdmin || $actor->institution_id !== null;
    }

    public function update(User $actor, Task $task): bool
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        if ($task->isAssignedTo($actor)) {
            return true;
        }

        return $actor->role->isStaff() && $this->sharesInstitution($actor, $task);
    }

    public function delete(User $actor, Task $task): bool
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return true;
        }

        return $actor->role->isStaff() && $this->sharesInstitution($actor, $task);
    }

    private function sharesInstitution(User $actor, Task $task): bool
    {
        return $actor->institution_id !== null && $actor->institution_id === $task->institution_id;
    }
}
