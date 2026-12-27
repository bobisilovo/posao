<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\WorkActivityStatus;
use App\Enums\WorkSessionStatus;
use App\Support\Transliteration;
use Carbon\CarbonImmutable;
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
    'activity_periods',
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
            'activity_periods' => 'array',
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

    /**
     * Move the session to a new activity status and record errand/break intervals.
     */
    public function transitionActivity(WorkActivityStatus $activity, ?CarbonInterface $at = null): void
    {
        if ($this->activity_status === $activity) {
            return;
        }

        $at ??= now();
        $timestamp = $at->toIso8601String();
        $periods = is_array($this->activity_periods) ? $this->activity_periods : [];

        foreach ($periods as $index => $period) {
            if (is_array($period) && ($period['ended_at'] ?? null) === null) {
                $periods[$index]['ended_at'] = $timestamp;
            }
        }

        if (in_array($activity, [WorkActivityStatus::OnErrand, WorkActivityStatus::OnBreak], true)) {
            $periods[] = [
                'status' => $activity->value,
                'started_at' => $timestamp,
                'ended_at' => null,
            ];
        }

        $attributes = [
            'activity_status' => $activity,
            'activity_changed_at' => $at,
            'activity_periods' => $periods,
        ];

        if ($activity === WorkActivityStatus::Finished) {
            $attributes['finished_at'] = $at;
        }

        $this->forceFill($attributes)->save();
    }

    /**
     * @return list<array{status: WorkActivityStatus, started_at: CarbonImmutable, ended_at: ?CarbonImmutable}>
     */
    public function activityPeriods(): array
    {
        $periods = $this->activity_periods;

        if (! is_array($periods)) {
            return [];
        }

        $normalized = [];

        foreach ($periods as $period) {
            if (! is_array($period) || ! isset($period['status'], $period['started_at'])) {
                continue;
            }

            $status = WorkActivityStatus::tryFrom((string) $period['status']);

            if ($status === null || ! in_array($status, [WorkActivityStatus::OnErrand, WorkActivityStatus::OnBreak], true)) {
                continue;
            }

            try {
                $startedAt = CarbonImmutable::parse((string) $period['started_at'])->timezone(config('app.timezone'));
                $endedAt = isset($period['ended_at'])
                    ? CarbonImmutable::parse((string) $period['ended_at'])->timezone(config('app.timezone'))
                    : null;
            } catch (\Throwable) {
                continue;
            }

            $normalized[] = [
                'status' => $status,
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
            ];
        }

        return $normalized;
    }

    /**
     * @return list<string>
     */
    public function activityNoteLines(): array
    {
        return array_map(
            fn (array $period): string => __('admin.work_sessions.day_note.entry', [
                'activity' => $period['status']->getLabel(),
                'started' => $period['started_at']->format('H:i'),
                'ended' => $period['ended_at']?->format('H:i') ?? __('admin.work_sessions.day_note.ongoing'),
            ]),
            $this->activityPeriods(),
        );
    }

    public function locationSummary(): string
    {
        if ($this->usesManualLocation()) {
            return Transliteration::forLocale(trim(($this->manual_street ?? '').' '.($this->manual_house_number ?? '')));
        }

        if ($this->latitude === null || $this->longitude === null) {
            return '-';
        }

        return number_format((float) $this->latitude, 7).', '.number_format((float) $this->longitude, 7);
    }

    public function accuracyValue(): ?string
    {
        if ($this->location_accuracy === null) {
            return null;
        }

        return rtrim(rtrim(number_format((float) $this->location_accuracy, 1, '.', ''), '0'), '.');
    }

    public function accuracyLabel(): ?string
    {
        $value = $this->accuracyValue();

        return $value === null ? null : '± '.$value.' m';
    }
}
