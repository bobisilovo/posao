@extends('layouts.employee')

@section('title', __('messages.history.title'))

@section('content')
    @php
        $statusClasses = match (true) {
            default => 'bg-slate-100 text-slate-700',
        };
        $periods = [
            'week' => __('messages.history.week'),
            'month' => __('messages.history.month'),
            'last_month' => __('messages.history.last_month'),
        ];
        $totalHours = intdiv($totalSeconds, 3600);
        $totalMinutes = intdiv($totalSeconds % 3600, 60);
    @endphp

    <section class="mx-auto w-full max-w-6xl px-4 py-5">
        <div class="mb-5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.history.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.history.subtitle') }}</p>
        </div>

        <div class="mb-4 flex gap-2 overflow-x-auto">
            @foreach ($periods as $periodKey => $periodLabel)
                <a href="{{ route('history.index', ['period' => $periodKey]) }}"
                   @class([
                       'shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition',
                       'bg-indigo-600 text-white shadow-sm' => $period === $periodKey,
                       'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' => $period !== $periodKey,
                   ])>
                    {{ $periodLabel }}
                </a>
            @endforeach
        </div>

        <p class="mb-4 text-xs text-slate-500">
            {{ $start->format('d.m.Y') }} &ndash; {{ $end->format('d.m.Y') }}
            &middot; {{ __('messages.history.total', ['hours' => sprintf('%d:%02d', $totalHours, $totalMinutes)]) }}
        </p>

        @if ($sessions->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                {{ __('messages.history.empty') }}
            </div>
        @else
            <div class="space-y-3">
                @foreach ($sessions as $session)
                    @php
                        $badge = match ($session->approval_status) {
                            \App\Enums\WorkSessionStatus::Pending => 'bg-amber-100 text-amber-800',
                            \App\Enums\WorkSessionStatus::Approved => 'bg-emerald-100 text-emerald-800',
                            \App\Enums\WorkSessionStatus::Rejected => 'bg-rose-100 text-rose-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-900">{{ $session->arrived_at->format('d.m.Y H:i') }}</p>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge }}">
                                {{ $session->approval_status->getLabel() }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $session->finished_at ? $session->finished_at->format('H:i') : __('messages.report.ongoing') }}
                            &middot; {{ gmdate('H:i', $session->elapsedSeconds()) }}
                        </p>
                        <p class="mt-2 text-xs text-slate-600">{{ $session->locationSummary() }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
