<?php

namespace App\Support;

use App\Models\Absence;
use App\Models\Activity;
use App\Models\Institution;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkSession;
use BackedEnum;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLogger
{
    /**
     * Attributes that should never be written to the audit log in clear text.
     *
     * @var list<string>
     */
    private const SENSITIVE_ATTRIBUTES = [
        'password',
        'remember_token',
    ];

    /**
     * Bookkeeping attributes that are not useful for auditing.
     *
     * @var list<string>
     */
    private const IGNORED_ATTRIBUTES = [
        'id',
        'created_at',
        'updated_at',
        'email_verified_at',
    ];

    /**
     * Record an activity when an authenticated actor changed a model.
     *
     * @param  array<string, mixed>|null  $changes
     */
    public function record(
        string $event,
        Model $subject,
        ?array $changes = null,
        ?User $actor = null,
        ?int $institutionId = null,
        ?string $subjectLabel = null,
    ): ?Activity {
        $actor ??= Auth::user() instanceof User ? Auth::user() : null;

        if ($actor === null) {
            return null;
        }

        return Activity::query()->create([
            'actor_id' => $actor->getKey(),
            'actor_name' => $actor->full_name,
            'institution_id' => $institutionId ?? $this->resolveInstitutionId($subject),
            'event' => $event,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'subject_label' => $subjectLabel ?? $this->resolveSubjectLabel($subject),
            'changes' => $changes === null || $changes === [] ? null : $changes,
        ]);
    }

    /**
     * Build a snapshot of a model's auditable attributes for a created event.
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public function changesForCreated(Model $subject): array
    {
        $changes = [];

        foreach ($subject->getAttributes() as $key => $value) {
            if ($this->shouldIgnoreAttribute($key)) {
                continue;
            }

            $changes[$key] = [
                'old' => null,
                'new' => $this->normalizeValue($key, $subject->getAttribute($key) ?? $value),
            ];
        }

        return $changes;
    }

    /**
     * Build a snapshot of changed attributes for an updated event.
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public function changesForUpdated(Model $subject): array
    {
        $changes = [];

        foreach (array_keys($subject->getChanges()) as $key) {
            if ($this->shouldIgnoreAttribute($key)) {
                continue;
            }

            $changes[$key] = [
                'old' => $this->normalizeValue($key, $subject->getOriginal($key)),
                'new' => $this->normalizeValue($key, $subject->getAttribute($key)),
            ];
        }

        return $changes;
    }

    /**
     * Build a snapshot of a model's auditable attributes for a deleted event.
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public function changesForDeleted(Model $subject): array
    {
        $changes = [];

        foreach ($subject->getAttributes() as $key => $value) {
            if ($this->shouldIgnoreAttribute($key)) {
                continue;
            }

            $changes[$key] = [
                'old' => $this->normalizeValue($key, $subject->getAttribute($key) ?? $value),
                'new' => null,
            ];
        }

        return $changes;
    }

    public function resolveInstitutionId(Model $subject): ?int
    {
        if ($subject instanceof Institution) {
            return (int) $subject->getKey();
        }

        if ($subject instanceof User || $subject instanceof WorkSession || $subject instanceof Absence || $subject instanceof Task) {
            $institutionId = $subject->institution_id;

            return $institutionId === null ? null : (int) $institutionId;
        }

        return null;
    }

    public function resolveSubjectLabel(Model $subject): string
    {
        if ($subject instanceof User) {
            $name = trim((string) $subject->full_name);
            $email = (string) $subject->email;

            return trim($name.($email !== '' ? " ({$email})" : ''));
        }

        if ($subject instanceof Institution) {
            return (string) $subject->name;
        }

        if ($subject instanceof WorkSession) {
            $employee = $subject->user?->full_name ?? __('admin.work_sessions.fields.employee');
            $arrivedAt = $subject->arrived_at?->format('d.m.Y H:i');

            return trim($employee.($arrivedAt ? " — {$arrivedAt}" : ''));
        }

        if ($subject instanceof Absence) {
            return trim(($subject->user?->full_name ?? '').' — '.$subject->start_date?->format('d.m.Y').' – '.$subject->end_date?->format('d.m.Y'));
        }

        if ($subject instanceof Task) {
            return (string) $subject->title;
        }

        return class_basename($subject).' #'.$subject->getKey();
    }

    private function shouldIgnoreAttribute(string $key): bool
    {
        return in_array($key, self::IGNORED_ATTRIBUTES, true);
    }

    private function normalizeValue(string $key, mixed $value): mixed
    {
        if (in_array($key, self::SENSITIVE_ATTRIBUTES, true)) {
            return $value === null ? null : '[changed]';
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof DateTimeInterface || $value instanceof CarbonInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_object($value)) {
            return method_exists($value, '__toString') ? (string) $value : class_basename($value);
        }

        if (is_string($value)) {
            return Str::limit($value, 1000, '...');
        }

        return $value;
    }
}
