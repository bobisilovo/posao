@extends('layouts.employee')

@section('title', __('messages.tasks.title'))

@section('content')
    @php
        $statusBadge = [
            'open' => 'bg-slate-100 text-slate-700',
            'in_progress' => 'bg-sky-100 text-sky-800',
            'completed' => 'bg-emerald-100 text-emerald-800',
        ];
    @endphp

    <section class="mx-auto w-full max-w-6xl px-4 py-5">
        <div class="mb-5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.tasks.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.tasks.subtitle') }}</p>
        </div>

        @if ($tasks->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                {{ __('messages.tasks.empty') }}
            </div>
        @else
            <div class="space-y-3">
                @foreach ($tasks as $task)
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" data-task-card>
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h2 class="text-base font-semibold text-slate-900">{{ $task->title }}</h2>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusBadge[$task->status->value] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $task->status->getLabel() }}
                            </span>
                        </div>

                        @if ($task->description)
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $task->description }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            @if ($task->due_date)
                                <span class="{{ $task->isOverdue() ? 'font-semibold text-rose-600' : '' }}">
                                    {{ __('messages.tasks.due_date') }}: {{ $task->due_date->format('d.m.Y') }}
                                    @if ($task->isOverdue())
                                        ({{ __('messages.tasks.overdue') }})
                                    @endif
                                </span>
                            @else
                                <span>{{ __('messages.tasks.no_due_date') }}</span>
                            @endif

                            @if ($task->createdBy)
                                <span>&middot; {{ __('messages.tasks.assigned_by') }}: {{ \App\Support\Transliteration::forLocale($task->createdBy->full_name) }}</span>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('tasks.status', $task) }}" class="mt-4 flex flex-wrap items-end gap-2">
                            @csrf
                            @method('PATCH')
                            <div class="min-w-40 flex-1">
                                <label for="task-status-{{ $task->id }}" class="block text-xs font-medium text-slate-600">
                                    {{ __('messages.tasks.update_status') }}
                                </label>
                                <select id="task-status-{{ $task->id }}" name="status"
                                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                    @foreach (\App\Enums\TaskStatus::cases() as $statusOption)
                                        <option value="{{ $statusOption->value }}" @selected($task->status === $statusOption)>
                                            {{ $statusOption->getLabel() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit"
                                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                                {{ __('messages.tasks.update_status') }}
                            </button>
                        </form>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
