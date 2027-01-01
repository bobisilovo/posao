<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'institution_id',
    'assigned_to_id',
    'created_by_id',
    'title',
    'description',
    'due_date',
    'status',
    'completed_at',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Primary (first) assignee, kept for backward compatibility.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    /**
     * All employees the task is assigned to.
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_assignees', 'task_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * @return list<string>
     */
    public function assigneeNames(): array
    {
        return $this->assignees()
            ->orderBy('users.first_name')
            ->orderBy('users.last_name')
            ->get(['users.first_name', 'users.last_name'])
            ->map(fn (User $user): string => $user->full_name)
            ->filter()
            ->values()
            ->all();
    }

    public function isAssignedTo(User $user): bool
    {
        if ($this->assigned_to_id === $user->getKey()) {
            return true;
        }

        return $this->assignees()->whereKey($user->getKey())->exists();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Limit tasks to records the actor is allowed to see.
     *
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return $query;
        }

        if ($actor->role === UserRole::Employee) {
            return $query->where(function (Builder $query) use ($actor): void {
                $query->where('assigned_to_id', $actor->getKey())
                    ->orWhereHas('assignees', fn (Builder $query) => $query->where('users.id', $actor->getKey()));
            });
        }

        if (! $actor->role->isStaff() || $actor->institution_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('institution_id', $actor->institution_id);
    }

    public function isCompleted(): bool
    {
        return $this->status === TaskStatus::Completed;
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && ! $this->isCompleted()
            && $this->due_date->isBefore(today());
    }
}
