@extends('layouts.app')

@section('title', config('app.name'))

@section('content')
    <x-hero />

    @auth
        @php($homeUser = auth()->user())
        <section class="mx-auto -mt-6 w-full max-w-6xl px-4 pb-16 sm:px-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <p class="text-lg font-semibold text-slate-900">
                    {{ __('messages.welcome.title', ['name' => \App\Support\Transliteration::forLocale($homeUser->first_name)]) }}
                </p>
                <p class="mt-1 text-sm text-slate-600">{{ __('messages.welcome.subtitle') }}</p>
                <p class="mt-4 text-sm text-slate-600">
                    {{ $homeUser->isStaff() ? __('messages.welcome.staff_note') : __('messages.welcome.user_note') }}
                </p>
            </div>
        </section>
    @endauth
@endsection
