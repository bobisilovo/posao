<?php

namespace App\Models;

use App\Enums\AbsenceStatus;
use App\Enums\AbsenceType;
use App\Enums\UserRole;
use Database\Factories\AbsenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'institution_id',
    'type',
    'start_date',
    'end_date',
    'reason',
    'certificate_path',
    'status',
    'reviewed_by_id',
    'reviewed_at',
    'review_note',
])]
class Absence extends Model
{
    /** @use HasFactory<AbsenceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AbsenceType::class,
            'status' => AbsenceStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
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
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    /**
     * Limit absences to records the actor is allowed to review.
     *
     * @param  Builder<Absence>  $query
     * @return Builder<Absence>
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

    public function isPending(): bool
    {
        return $this->status === AbsenceStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === AbsenceStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->status === AbsenceStatus::Rejected;
    }

    public function hasCertificate(): bool
    {
        return $this->certificate_path !== null && $this->certificate_path !== '';
    }

    public function daysCount(): int
    {
        return (int) $this->start_date->diffInDays($this->end_date) + 1;
    }
}
