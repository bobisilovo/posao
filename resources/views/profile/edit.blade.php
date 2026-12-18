@extends('layouts.app')

@section('title', __('messages.profile.title').' · '.\App\Support\Transliteration::forLocale(config('app.name')))

@section('content')
    @php($profileUser = $user)
    <section class="mx-auto w-full max-w-3xl px-4 py-12 sm:px-6">
        <div class="mb-6">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                {{ __('messages.profile.back') }}
            </a>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ __('messages.profile.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.profile.subtitle') }}</p>
        </div>

        <div class="mb-6 grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('messages.profile.role_label') }}</p>
                <p class="mt-1">
                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                        {{ $profileUser->role->label() }}
                    </span>
                </p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('messages.profile.institution_label') }}</p>
                <p class="mt-1 text-sm text-slate-800">
                    {{ $profileUser->institution ? \App\Support\Transliteration::forLocale($profileUser->institution->name) : __('messages.profile.no_institution') }}
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
            @csrf
            @method('PATCH')

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('messages.profile.account_section') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('messages.profile.account_description') }}</p>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-slate-700">
                            {{ __('messages.profile.first_name') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="first_name" name="first_name" type="text" value="{{ \App\Support\Transliteration::forLocale(old('first_name', $profileUser->first_name)) }}" required autocomplete="given-name"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('first_name') border-rose-400 @enderror">
                        @error('first_name')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="last_name" class="block text-sm font-medium text-slate-700">
                            {{ __('messages.profile.last_name') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="last_name" name="last_name" type="text" value="{{ \App\Support\Transliteration::forLocale(old('last_name', $profileUser->last_name)) }}" required autocomplete="family-name"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('last_name') border-rose-400 @enderror">
                        @error('last_name')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">
                            {{ __('messages.profile.email') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="email" name="email" type="email" value="{{ old('email', $profileUser->email) }}" required autocomplete="email"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('email') border-rose-400 @enderror">
                        @error('email')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-slate-700">{{ __('messages.profile.phone') }}</label>
                        <input id="phone" name="phone" type="tel" value="{{ \App\Support\Transliteration::forLocale(old('phone', $profileUser->phone)) }}" autocomplete="tel"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('phone') border-rose-400 @enderror">
                        @error('phone')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-medium text-slate-700">{{ __('messages.profile.address') }}</label>
                        <input id="address" name="address" type="text" value="{{ \App\Support\Transliteration::forLocale(old('address', $profileUser->address)) }}" autocomplete="street-address"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('address') border-rose-400 @enderror">
                        @error('address')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('messages.profile.password_section') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('messages.profile.password_description') }}</p>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="current_password" class="block text-sm font-medium text-slate-700">{{ __('messages.profile.current_password') }}</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('current_password') border-rose-400 @enderror">
                        @error('current_password')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="hidden sm:block"></div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700">{{ __('messages.profile.password') }}</label>
                        <input id="password" name="password" type="password" autocomplete="new-password"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('password') border-rose-400 @enderror">
                        @error('password')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700">{{ __('messages.profile.password_confirmation') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    {{ __('messages.profile.save') }}
                </button>
            </div>
        </form>
    </section>
@endsection
