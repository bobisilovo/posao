@extends('layouts.app')

@section('title', __('messages.auth.forgot_title').' · '.\App\Support\Transliteration::forLocale(config('app.name')))

@section('content')
    <section class="mx-auto flex w-full max-w-md flex-col px-4 py-14 sm:px-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.auth.forgot_title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.auth.forgot_subtitle') }}</p>

            <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">
                        {{ __('messages.auth.email') }} <span class="text-rose-500">*</span>
                    </label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                           class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('email') border-rose-400 @enderror"
                           placeholder="ime@primer.rs">
                    @error('email')
                        <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    {{ __('messages.auth.send_reset_link') }}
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
