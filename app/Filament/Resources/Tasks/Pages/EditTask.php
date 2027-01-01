<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Resources\Tasks\Schemas\TaskForm;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditTask extends EditRecord
{
    protected static string $resource = TaskResource::class;

    /**
     * @var list<int>
     */
    protected array $assigneeIds = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $task = $this->getRecord();

        $data['assignee_ids'] = $task->assignees()->pluck('users.id')->all();

        if ($data['assignee_ids'] === [] && $task->assigned_to_id !== null) {
            $data['assignee_ids'] = [$task->assigned_to_id];
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $employees = TaskForm::resolveAssignableEmployees((array) ($data['assignee_ids'] ?? []));
        $first = $employees->first();

        abort_unless($first instanceof User, 422);

        $this->assigneeIds = $employees->modelKeys();

        $data['assigned_to_id'] = $first->getKey();
        $data['institution_id'] = $first->institution_id;

        unset($data['assignee_ids'], $data['institution_filter']);

        return $data;
    }

    protected function afterSave(): void
    {
        $task = $this->record;
        $current = $task->assignees()->pluck('users.id')->all();

        $task->assignees()->sync($this->assigneeIds);

        $newIds = array_diff($this->assigneeIds, $current);

        if ($newIds !== []) {
            User::query()
                ->whereIn('id', $newIds)
                ->get()
                ->each(fn (User $employee) => $employee->notify(new TaskAssignedNotification(
                    $task->getKey(),
                    $task->title,
                    $task->due_date?->toDateString(),
                )));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
