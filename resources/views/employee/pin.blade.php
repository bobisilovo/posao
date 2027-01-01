@extends('layouts.employee')

@section('title', __('messages.pin.title'))

@section('content')
    @php($pinUser = auth()->user())

    <section class="mx-auto w-full max-w-3xl px-4 py-5">
        <div class="mb-5">
            <a href="{{ route('more.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                &larr; {{ __('messages.more.title') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.pin.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.pin.subtitle') }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-pin-settings="{{ $pinUser->getKey() }}">
            <p class="text-sm font-medium text-slate-700" data-pin-state></p>

            <div class="mt-4 space-y-4">
                <div>
                    <label for="pin_current" class="block text-sm font-medium text-slate-700">{{ __('messages.pin.current') }}</label>
                    <input id="pin_current" type="password" inputmode="numeric" autocomplete="off" maxlength="6"
                           data-pin-current
                           class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tracking-[0.3em] text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="pin_new" class="block text-sm font-medium text-slate-700">{{ __('messages.pin.new') }}</label>
                    <input id="pin_new" type="password" inputmode="numeric" autocomplete="off" maxlength="6"
                           data-pin-new
                           class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tracking-[0.3em] text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="pin_confirm" class="block text-sm font-medium text-slate-700">{{ __('messages.pin.confirm') }}</label>
                    <input id="pin_confirm" type="password" inputmode="numeric" autocomplete="off" maxlength="6"
                           data-pin-confirm
                           class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tracking-[0.3em] text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>

            <p class="mt-3 hidden text-sm font-medium" data-pin-status></p>

            <div class="mt-5 flex flex-wrap gap-2">
                <button type="button" data-pin-save
                        class="flex-1 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                    {{ __('messages.pin.save') }}
                </button>
                <button type="button" data-pin-remove
                        class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                    {{ __('messages.pin.disable') }}
                </button>
            </div>

            <p class="mt-4 text-xs leading-relaxed text-slate-500">{{ __('messages.pin.logout_help') }}</p>
        </div>
    </section>
@endsection
