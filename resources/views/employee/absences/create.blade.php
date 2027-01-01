@extends('layouts.employee')

@section('title', $type->getLabel())

@section('content')
    <section class="mx-auto w-full max-w-3xl px-4 py-5">
        <div class="mb-5">
            <a href="{{ route('absences.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                &larr; {{ __('messages.absences.title') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                {{ $type === \App\Enums\AbsenceType::Sick ? __('messages.absences.report_sick') : __('messages.absences.request_annual') }}
            </h1>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('absences.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <input type="hidden" name="type" value="{{ $type->value }}">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-slate-700">{{ __('messages.absences.fields.start_date') }}</label>
                        <input id="start_date" name="start_date" type="date" required
                               value="{{ old('start_date', now()->toDateString()) }}"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('start_date') border-rose-400 @enderror">
                        @error('start_date')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-slate-700">{{ __('messages.absences.fields.end_date') }}</label>
                        <input id="end_date" name="end_date" type="date" required
                               value="{{ old('end_date', now()->toDateString()) }}"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('end_date') border-rose-400 @enderror">
                        @error('end_date')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="reason" class="block text-sm font-medium text-slate-700">{{ __('messages.absences.fields.reason') }}</label>
                    <textarea id="reason" name="reason" rows="3" maxlength="2000"
                              class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('reason') border-rose-400 @enderror">{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                @if ($type->requiresCertificate())
                    <div>
                        <label for="certificate" class="block text-sm font-medium text-slate-700">
                            {{ __('messages.absences.certificate_upload') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="certificate" name="certificate" type="file" required
                               accept="image/jpeg,image/png,image/webp,application/pdf"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-indigo-700 @error('certificate') border-rose-400 @enderror">
                        <p class="mt-1.5 text-xs text-slate-500">{{ __('messages.absences.certificate_hint') }}</p>
                        @error('certificate')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="flex flex-wrap gap-3">
                    <button type="submit"
                            class="flex-1 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                        {{ __('messages.absences.actions.submit') }}
                    </button>
                    <a href="{{ route('absences.index') }}"
                       class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        {{ __('messages.absences.actions.cancel') }}
                    </a>
                </div>
            </form>
        </div>
    </section>
@endsection
