<?php

namespace App\Actions\WorkSessions;

use App\Enums\UserRole;
use App\Enums\WorkSessionStatus;
use App\Models\User;
use App\Models\WorkSession;
use App\Models\WorkSite;
use App\Notifications\WorkSessionReviewedNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CopyWorkSession
{
    /**
     * Copy the same work session to one or more employees.
     *
     * @param  array<int, int|string>  $employeeIds
     * @return array{created: int, skipped: int, skipped_names: list<string>}
     *
     * @throws ValidationException
     */
    public function handle(WorkSession $source, User $actor, array $employeeIds): array
    {
        Gate::forUser($actor)->authorize('copy', $source);

        $ids = collect($employeeIds)
            ->filter(fn (mixed $id): bool => is_numeric($id))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages([
                'employee_ids' => __('admin.work_sessions.errors.employees_required'),
            ]);
        }

        $query = User::query()
            ->whereIn('id', $ids->all())
            ->where('role', UserRole::Employee->value)
            ->where('is_active', true)
            ->whereNotNull('institution_id');

        if ($actor->role !== UserRole::SuperAdmin) {
            $query->where('institution_id', $source->institution_id);
        }

        $employees = $query->orderBy('first_name')->orderBy('last_name')->get();

        if ($employees->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'employee_ids' => __('admin.work_sessions.errors.invalid_employee'),
            ]);
        }

        $created = 0;
        $skipped = 0;
        $skippedNames = [];

        foreach ($employees as $employee) {
            $alreadyCopied = WorkSession::query()
                ->where('user_id', $employee->getKey())
                ->where('source_work_session_id', $source->getKey())
                ->exists();

            if ($employee->getKey() === $source->user_id
                || $alreadyCopied
                || $employee->activeWorkSession() !== null) {
                $skipped++;
                $skippedNames[] = $employee->full_name;

                continue;
            }

            $siteId = $source->work_site_id;
            $siteName = $source->work_site_name;

            if ($siteId !== null) {
                $site = WorkSite::query()->find($siteId);

                if ($site === null || $site->institution_id !== $employee->institution_id) {
                    $siteId = null;
                    $siteName = null;
                }
            }

            $session = WorkSession::query()->create([
                'user_id' => $employee->getKey(),
                'institution_id' => $employee->institution_id,
                'work_site_id' => $siteId,
                'work_site_name' => $siteName,
                'source_work_session_id' => $source->getKey(),
                'copied_by_id' => $actor->getKey(),
                'approval_status' => WorkSessionStatus::Approved,
                'activity_status' => $source->activity_status,
                'arrived_at' => $source->arrived_at,
                'finished_at' => $source->finished_at,
                'activity_changed_at' => $source->activity_changed_at,
                'activity_periods' => $source->activity_periods,
                'arrived_alone' => true,
                'arrived_with' => null,
                'detected_latitude' => $source->detected_latitude,
                'detected_longitude' => $source->detected_longitude,
                'detected_address' => $source->detected_address,
                'latitude' => $source->latitude,
                'longitude' => $source->longitude,
                'location_accuracy' => $source->location_accuracy,
                'street_offset' => $source->street_offset ?? 0,
                'number_offset' => $source->number_offset ?? 0,
                'location_adjusted' => $source->location_adjusted,
                'manual_street' => $source->manual_street,
                'manual_house_number' => $source->manual_house_number,
                'selected_address' => $source->selected_address,
                'selected_latitude' => $source->selected_latitude,
                'selected_longitude' => $source->selected_longitude,
                'distance_meters' => $source->distance_meters,
                'selected_distance_meters' => $source->selected_distance_meters,
                'workplace_radius_meters' => $source->workplace_radius_meters,
                'approved_by_id' => $actor->getKey(),
                'approved_at' => now(),
                'rejected_by_id' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            $employee->notify(new WorkSessionReviewedNotification($session->getKey(), true));
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'skipped_names' => $skippedNames,
        ];
    }
}
