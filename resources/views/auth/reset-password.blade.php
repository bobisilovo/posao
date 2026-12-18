@extends('layouts.app')

@section('title', __('messages.auth.reset_title').' · '.\App\Support\Transliteration::forLocale(config('app.name')))

@section('content')
    <section class="mx-auto flex w-full max-w-md flex-col px-4 py-14 sm:px-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.auth.reset_title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.auth.reset_subtitle') }}</p>

            <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">
                        {{ __('messages.auth.email') }} <span class="text-rose-500">*</span>
                    </label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required readonly aria-readonly="true" autocomplete="email"
                           class="mt-1.5 block w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600 shadow-sm outline-none focus:border-slate-300 focus:ring-0 @error('email') border-rose-400 @enderror">
                    @error('email')
                        <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">
                        {{ __('messages.auth.new_password') }} <span class="text-rose-500">*</span>
                    </label>
                    <input id="password" name="password" type="password" required autocomplete="new-password"
                           class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('password') border-rose-400 @enderror">
                    @error('password')
                        <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700">
                        {{ __('messages.auth.password_confirmation') }} <span class="text-rose-500">*</span>
                    </label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                           class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                </div>

                <button type="submit"
                        class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    {{ __('messages.auth.reset_submit') }}
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">
                    {{ __('messages.auth.back_to_login') }}
                </a>
            </p>
        </div>
    </section>
@endsection
