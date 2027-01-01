@extends('layouts.employee')

@section('title', __('messages.absences.title'))

@section('content')
    @php
        $statusClasses = [
            'pending' => 'bg-amber-100 text-amber-800',
            'approved' => 'bg-emerald-100 text-emerald-800',
            'rejected' => 'bg-rose-100 text-rose-800',
        ];
    @endphp

    <section class="mx-auto w-full max-w-6xl px-4 py-5">
        <div class="mb-5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.absences.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.absences.subtitle') }}</p>
        </div>

        <div class="mb-5 grid gap-2.5 sm:grid-cols-2">
            <a href="{{ route('absences.create', \App\Enums\AbsenceType::Annual->value) }}"
               class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-center text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100">
                {{ __('messages.absences.request_annual') }}
            </a>
            <a href="{{ route('absences.create', \App\Enums\AbsenceType::Sick->value) }}"
               class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-center text-sm font-semibold text-amber-800 transition hover:bg-amber-100">
                {{ __('messages.absences.report_sick') }}
            </a>
        </div>

        @if ($absences->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                {{ __('messages.absences.empty') }}
            </div>
        @else
            <div class="space-y-3">
                @foreach ($absences as $absence)
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" data-absence-card>
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ $absence->type->getLabel() }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $absence->start_date->format('d.m.Y') }} &ndash; {{ $absence->end_date->format('d.m.Y') }}
                                    &middot; {{ $absence->daysCount() }} {{ __('messages.absences.days') }}
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$absence->status->value] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $absence->status->getLabel() }}
                            </span>
                        </div>

                        @if ($absence->reason)
                            <p class="mt-2 text-sm text-slate-600">{{ $absence->reason }}</p>
                        @endif

                        @if ($absence->review_note)
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                                <span class="font-semibold">{{ __('messages.absences.review_note') }}:</span>
                                {{ $absence->review_note }}
                            </p>
                        @endif

                        @if ($absence->hasCertificate())
                            <a href="{{ route('absences.certificate', $absence) }}" target="_blank" rel="noopener"
                               class="mt-3 inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                {{ __('messages.absences.view_certificate') }}
                            </a>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
