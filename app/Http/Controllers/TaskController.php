<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        $tasks = $user->assignedTasks()
            ->with('createdBy')
            ->orderByRaw('CASE WHEN tasks.status = ? THEN 1 ELSE 0 END', [TaskStatus::Completed->value])
            ->orderByRaw('tasks.due_date IS NULL')
            ->orderBy('tasks.due_date')
            ->latest('tasks.id')
            ->get();

        return view('employee.tasks', [
            'tasks' => $tasks,
        ]);
    }

    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);
        abort_unless($task->isAssignedTo($user), 403);

        Gate::authorize('update', $task);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
        ]);

        $status = TaskStatus::from($validated['status']);

        $task->forceFill([
            'status' => $status,
            'completed_at' => $status === TaskStatus::Completed ? now() : null,
        ])->save();

        return redirect()
            ->route('tasks.index')
            ->with('status', __('messages.tasks.status_updated'));
    }
}
