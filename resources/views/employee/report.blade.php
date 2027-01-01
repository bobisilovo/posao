@extends('layouts.employee')

@section('title', __('messages.report.title'))

@section('content')
    @php
        $formatDuration = static function (int $seconds): string {
            $hours = intdiv($seconds, 3600);
            $minutes = intdiv($seconds % 3600, 60);

            return sprintf('%d:%02d', $hours, $minutes);
        };
    @endphp

    <section class="mx-auto w-full max-w-6xl px-4 py-5">
        <div class="mb-5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.report.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.report.subtitle') }}</p>
        </div>

        <div class="mb-5 flex items-center justify-between gap-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
            <a href="{{ route('report.index', ['month' => $previousMonth]) }}"
               class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                &larr; {{ __('messages.report.previous') }}
            </a>
            <div class="text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('messages.report.month') }}</p>
                <p class="text-base font-bold text-slate-900">{{ $monthStart->format('m/Y') }}</p>
            </div>
            <a href="{{ route('report.index', ['month' => $nextMonth]) }}"
               class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                {{ __('messages.report.next') }} &rarr;
            </a>
        </div>

        <div class="mb-5 grid grid-cols-2 gap-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('messages.report.work_days') }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $workDays }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('messages.report.total') }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $formatDuration($totalSeconds) }} h</p>
                <p class="mt-1 text-[11px] font-medium text-slate-500">
                    {{ __('messages.report.break_total', ['duration' => $formatDuration($breakSeconds)]) }}
                    &middot;
                    {{ __('messages.report.errand_total', ['duration' => $formatDuration($errandSeconds)]) }}
                </p>
            </div>
        </div>

        @if ($sessionsByDay->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                {{ __('messages.report.empty') }}
            </div>
        @else
            <div class="space-y-3">
                @foreach ($sessionsByDay as $day => $daySessions)
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" data-report-day>
                        <h2 class="text-sm font-bold text-slate-900">{{ $monthStart->copy()->day($day)->format('d.m.Y') }}</h2>

                        <div class="mt-3 space-y-3">
                            @foreach ($daySessions as $session)
                                @php
                                    $breaks = collect($session->activityPeriods())->where('status', \App\Enums\WorkActivityStatus::OnBreak);
                                    $errands = collect($session->activityPeriods())->where('status', \App\Enums\WorkActivityStatus::OnErrand);
                                    $sessionSeconds = $session->isRejected() ? 0 : $session->recognizedSeconds();
                                    $sessionBreakSeconds = $session->isRejected() ? 0 : $session->breakSeconds();
                                    $sessionErrandSeconds = $session->isRejected() ? 0 : $session->errandSeconds();
                                @endphp
                                <div class="rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span>
                                            <span class="font-semibold">{{ __('messages.report.arrival') }}:</span>
                                            {{ $session->arrived_at->format('H:i') }}
                                        </span>
                                        <span>
                                            <span class="font-semibold">{{ __('messages.report.departure') }}:</span>
                                            {{ $session->finished_at?->format('H:i') ?? __('messages.report.ongoing') }}
                                        </span>
                                        <span class="font-semibold text-slate-900">{{ $formatDuration($sessionSeconds) }} h</span>
                                    </div>

                                    <p class="mt-2 text-[11px] font-medium text-slate-500">
                                        {{ __('messages.report.break_total', ['duration' => $formatDuration($sessionBreakSeconds)]) }}
                                        &middot;
                                        {{ __('messages.report.errand_total', ['duration' => $formatDuration($sessionErrandSeconds)]) }}
                                    </p>

                                    @if ($breaks->isNotEmpty())
                                        <div class="mt-2 text-xs">
                                            <span class="font-semibold">{{ __('messages.report.breaks') }}:</span>
                                            @foreach ($breaks as $break)
                                                <span class="ml-1 inline-block rounded bg-amber-100 px-1.5 py-0.5 text-amber-800">
                                                    {{ $break['started_at']->format('H:i') }}&ndash;{{ $break['ended_at']?->format('H:i') ?? __('messages.report.ongoing') }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if ($errands->isNotEmpty())
                                        <div class="mt-1.5 text-xs">
                                            <span class="font-semibold">{{ __('messages.report.errands') }}:</span>
                                            @foreach ($errands as $errand)
                                                <span class="ml-1 inline-block rounded bg-sky-100 px-1.5 py-0.5 text-sky-800">
                                                    {{ $errand['started_at']->format('H:i') }}&ndash;{{ $errand['ended_at']?->format('H:i') ?? __('messages.report.ongoing') }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
