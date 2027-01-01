<?php

use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\Pages\CreateTask;
use App\Filament\Resources\Tasks\Pages\ListTasks;
use App\Models\Institution;
use App\Models\Task;
use App\Models\User;
use Livewire\Livewire;

test('employee sees only their own tasks and can update status', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $colleague = User::factory()->employee($institution)->create();

    $ownTask = Task::factory()->forEmployee($employee)->create([
        'title' => 'Popis robe',
        'due_date' => now()->addDays(2)->toDateString(),
        'status' => TaskStatus::Open,
    ]);
    Task::factory()->forEmployee($colleague)->create(['title' => 'Tuđi zadatak']);

    $this->actingAs($employee)
        ->get(route('tasks.index'))
        ->assertOk()
        ->assertSee('Popis robe')
        ->assertDontSee('Tuđi zadatak');

    $this->actingAs($employee)
        ->patch(route('tasks.status', $ownTask), ['status' => TaskStatus::Completed->value])
        ->assertRedirect(route('tasks.index'))
        ->assertSessionHas('status', __('messages.tasks.status_updated'));

    $ownTask->refresh();

    expect($ownTask->status)->toBe(TaskStatus::Completed)
        ->and($ownTask->completed_at)->not->toBeNull();

    $this->actingAs($employee)
        ->patch(route('tasks.status', $ownTask), ['status' => TaskStatus::InProgress->value])
        ->assertRedirect(route('tasks.index'));

    expect($ownTask->refresh()->status)->toBe(TaskStatus::InProgress)
        ->and($ownTask->completed_at)->toBeNull();
});

test('employee cannot update someone elses task or access tasks as staff', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $colleague = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();
    $task = Task::factory()->forEmployee($colleague)->create();

    $this->actingAs($employee)
        ->patch(route('tasks.status', $task), ['status' => TaskStatus::Completed->value])
        ->assertForbidden();

    expect($task->refresh()->status)->toBe(TaskStatus::Open);

    $this->actingAs($admin)
        ->get(route('tasks.index'))
        ->assertForbidden();
});

test('admin creates a task through filament and notifies the employee', function () {
    $institution = Institution::factory()->create();
    $employee = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin);

    Livewire::test(CreateTask::class)
        ->fillForm([
            'assignee_ids' => [$employee->id],
            'title' => 'Pripremi izveštaj',
            'description' => 'Mesečni izveštaj za pravnu službu.',
            'due_date' => now()->addWeek()->toDateString(),
            'status' => TaskStatus::Open->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $task = Task::query()->sole();

    expect($task->assigned_to_id)->toBe($employee->id)
        ->and($task->assignees()->pluck('users.id')->all())->toBe([$employee->id])
        ->and($task->institution_id)->toBe($institution->id)
        ->and($task->created_by_id)->toBe($admin->id)
        ->and($task->title)->toBe('Pripremi izveštaj');

    expect($employee->notifications()->count())->toBe(1)
        ->and($employee->notifications()->first()->data['category'])->toBe('task');

    $this->actingAs($employee)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Pripremi izveštaj')
        ->assertSee(__('messages.notifications.task.assigned_title'));
});

test('admin can only assign tasks to employees in their institution', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employeeA = User::factory()->employee($institutionA)->create();
    $employeeB = User::factory()->employee($institutionB)->create();
    $adminA = User::factory()->admin($institutionA)->create();

    $this->actingAs($adminA);

    Livewire::test(CreateTask::class)
        ->fillForm([
            'assignee_ids' => [$employeeB->id],
            'title' => 'Nedozvoljen zadatak',
            'status' => TaskStatus::Open->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['assignee_ids']);

    expect(Task::query()->count())->toBe(0)
        ->and($employeeA->notifications()->count())->toBe(0);
});

test('same task can be assigned to multiple employees and each sees and updates it', function () {
    $institution = Institution::factory()->create();
    $first = User::factory()->employee($institution)->create();
    $second = User::factory()->employee($institution)->create();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin);

    Livewire::test(CreateTask::class)
        ->fillForm([
            'assignee_ids' => [$first->id, $second->id],
            'title' => 'Zajednički popis',
            'status' => TaskStatus::Open->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $task = Task::query()->sole();

    expect($task->assignees()->pluck('users.id')->all())
        ->toEqualCanonicalizing([$first->id, $second->id]);

    expect([$first->id, $second->id])->toContain($task->assigned_to_id)
        ->and($first->notifications()->count())->toBe(1)
        ->and($second->notifications()->count())->toBe(1);

    $this->actingAs($first)
        ->get(route('tasks.index'))
        ->assertOk()
        ->assertSee('Zajednički popis');

    $this->actingAs($second)
        ->patch(route('tasks.status', $task), ['status' => TaskStatus::Completed->value])
        ->assertRedirect(route('tasks.index'));

    expect($task->refresh()->status)->toBe(TaskStatus::Completed);
});

test('task table is scoped to the reviewers institution', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $employeeA = User::factory()->employee($institutionA)->create();
    $employeeB = User::factory()->employee($institutionB)->create();
    $adminA = User::factory()->admin($institutionA)->create();
    $adminB = User::factory()->admin($institutionB)->create();

    $taskA = Task::factory()->forEmployee($employeeA)->create(['title' => 'Zadatak A']);
    $taskB = Task::factory()->forEmployee($employeeB)->create(['title' => 'Zadatak B']);

    $this->actingAs($adminA);

    Livewire::test(ListTasks::class)
        ->assertCanSeeTableRecords([$taskA])
        ->assertCanNotSeeTableRecords([$taskB]);

    $this->actingAs($adminA)
        ->get("/admin/tasks/{$taskB->id}")
        ->assertNotFound();

    $this->actingAs($adminB)
        ->get("/admin/tasks/{$taskB->id}")
        ->assertOk();
});
