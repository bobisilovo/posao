<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'actor_id',
    'actor_name',
    'institution_id',
    'event',
    'subject_type',
    'subject_id',
    'subject_label',
    'changes',
])]
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'actor_id' => 'integer',
            'institution_id' => 'integer',
            'subject_id' => 'integer',
            'changes' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Limit activities to records the actor may see.
     *
     * Super admins see every activity. Other staff will only see activity
     * belonging to their own institution once access is opened to them.
     *
     * @param  Builder<Activity>  $query
     * @return Builder<Activity>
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

    public function getEventLabel(): string
    {
        $key = 'admin.activities.events.'.$this->event;
        $translated = __($key);

        return is_string($translated) && $translated !== $key ? $translated : $this->event;
    }

    public function getFieldLabel(string $field): string
    {
        $key = 'admin.activities.attributes.'.$field;
        $translated = __($key);

        return is_string($translated) && $translated !== $key
            ? $translated
            : str_replace('_', ' ', $field);
    }

    /**
     * @return array<string, string>
     */
    public function getFormattedChanges(): array
    {
        $formatted = [];

        foreach ($this->changes ?? [] as $field => $change) {
            if (! is_array($change)) {
                continue;
            }

            $old = $this->formatValue($change['old'] ?? null);
            $new = $this->formatValue($change['new'] ?? null);

            $formatted[$this->getFieldLabel((string) $field)] = match (true) {
                $old === '-' => $new,
                $new === '-' => $old,
                default => "{$old} → {$new}",
            };
        }

        return $formatted;
    }

    public function getChangesSummary(): string
    {
        return implode(', ', array_keys($this->getFormattedChanges()));
    }

    private function formatValue(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '' => '-',
            is_bool($value) => $value ? __('admin.activities.yes') : __('admin.activities.no'),
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE) ?: '-',
            default => (string) $value,
        };
    }
}
