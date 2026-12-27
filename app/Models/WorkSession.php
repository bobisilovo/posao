<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\WorkActivityStatus;
use App\Enums\WorkSessionStatus;
use Carbon\CarbonInterface;
use Database\Factories\WorkSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'institution_id',
    'approval_status',
    'activity_status',
    'arrived_at',
    'finished_at',
    'activity_changed_at',
    'arrived_alone',
    'arrived_with',
    'detected_latitude',
    'detected_longitude',
    'latitude',
    'longitude',
    'location_accuracy',
    'street_offset',
    'number_offset',
    'location_adjusted',
    'manual_street',
    'manual_house_number',
])]
class WorkSession extends Model
{
    /** @use HasFactory<WorkSessionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approval_status' => WorkSessionStatus::class,
            'activity_status' => WorkActivityStatus::class,
            'arrived_at' => 'datetime',
            'finished_at' => 'datetime',
            'activity_changed_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'arrived_alone' => 'boolean',
            'location_adjusted' => 'boolean',
            'location_accuracy' => 'float',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'detected_latitude' => 'decimal:7',
            'detected_longitude' => 'decimal:7',
            'street_offset' => 'integer',
            'number_offset' => 'integer',
            'user_id' => 'integer',
            'institution_id' => 'integer',
            'approved_by_id' => 'integer',
            'rejected_by_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by_id');
    }

    /**
     * Limit sessions to records the actor is allowed to review.
     *
     * @param  Builder<WorkSession>  $query
     * @return Builder<WorkSession>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return $query;
        }

        if (! $actor->role->isStaff() || $actor->institution_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('institution_id', $actor->institution_id);
    }

    /**
     * Limit sessions to arrivals that are still open for the employee.
     *
     * @param  Builder<WorkSession>  $query
     * @return Builder<WorkSession>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereIn('approval_status', [
                WorkSessionStatus::Pending->value,
                WorkSessionStatus::Approved->value,
            ])
            ->where('activity_status', '!=', WorkActivityStatus::Finished->value);
    }

    public function usesManualLocation(): bool
    {
        return $this->manual_street !== null || $this->manual_house_number !== null;
    }

    public function isActive(): bool
    {
        return in_array($this->approval_status, [WorkSessionStatus::Pending, WorkSessionStatus::Approved], true)
            && $this->activity_status !== WorkActivityStatus::Finished;
    }

    public function isPending(): bool
    {
        return $this->approval_status === WorkSessionStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->approval_status === WorkSessionStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->approval_status === WorkSessionStatus::Rejected;
    }

    public function isFinished(): bool
    {
        return $this->activity_status === WorkActivityStatus::Finished;
    }

    public function elapsedSeconds(?CarbonInterface $at = null): int
    {
        $end = $this->finished_at ?? $at ?? now();

        return max(0, $end->getTimestamp() - $this->arrived_at->getTimestamp());
    }
}
