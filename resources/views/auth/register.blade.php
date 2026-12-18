@extends('layouts.app')

@section('title', __('messages.auth.register_title').' · '.\App\Support\Transliteration::forLocale(config('app.name')))

@section('content')
    <section class="mx-auto flex w-full max-w-lg flex-col px-4 py-14 sm:px-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.auth.register_title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.auth.register_subtitle') }}</p>

            @include('auth.partials.register-form')

            <p class="mt-6 text-center text-sm text-slate-600">
                {{ __('messages.auth.have_account') }}
                <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">
                    {{ __('messages.auth.login_link') }}
                </a>
            </p>
        </div>
    </section>
@endsection
