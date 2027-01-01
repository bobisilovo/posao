<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Resources\Tasks\Schemas\TaskForm;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use Filament\Resources\Pages\CreateRecord;

class CreateTask extends CreateRecord
{
    protected static string $resource = TaskResource::class;

    /**
     * @var list<int>
     */
    protected array $assigneeIds = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        $employees = TaskForm::resolveAssignableEmployees((array) ($data['assignee_ids'] ?? []));
        $first = $employees->first();

        abort_unless($first instanceof User, 422);

        $this->assigneeIds = $employees->modelKeys();

        $data['assigned_to_id'] = $first->getKey();
        $data['institution_id'] = $first->institution_id;
        $data['created_by_id'] = $actor->getKey();

        unset($data['assignee_ids'], $data['institution_filter']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $task = $this->record;
        $task->assignees()->sync($this->assigneeIds);

        foreach ($task->assignees as $employee) {
            $employee->notify(new TaskAssignedNotification(
                $task->getKey(),
                $task->title,
                $task->due_date?->toDateString(),
            ));
        }
    }
}
