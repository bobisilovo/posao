@extends('layouts.employee')

@section('title', __('messages.more.title'))

@section('content')
    <section class="mx-auto w-full max-w-6xl px-4 py-5">
        <div class="mb-5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.more.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.more.subtitle') }}</p>
        </div>

        <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-sm font-semibold text-slate-900">{{ \App\Support\Transliteration::forLocale($user->full_name) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $user->email }}</p>
            @if ($user->institution)
                <p class="mt-1 text-xs text-slate-500">{{ \App\Support\Transliteration::forLocale($user->institution->name) }}</p>
            @endif
        </div>

        <nav class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <a href="{{ route('profile.edit') }}" class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5 text-sm font-medium text-slate-800 transition hover:bg-slate-50">
                <span>{{ __('messages.more.profile') }}</span>
                <span class="text-slate-400">&rsaquo;</span>
            </a>
            <a href="{{ route('history.index') }}" class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5 text-sm font-medium text-slate-800 transition hover:bg-slate-50">
                <span>{{ __('messages.more.history') }}</span>
                <span class="text-slate-400">&rsaquo;</span>
            </a>
            <a href="{{ route('notifications.index') }}" class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5 text-sm font-medium text-slate-800 transition hover:bg-slate-50">
                <span>{{ __('messages.more.notifications') }}</span>
                <span class="flex items-center gap-2 text-slate-400">
                    @if ($unreadNotificationsCount > 0)
                        <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 text-[10px] font-bold text-white">{{ $unreadNotificationsCount }}</span>
                    @endif
                    &rsaquo;
                </span>
            </a>
            <a href="{{ route('more.pin') }}" class="flex items-center justify-between px-4 py-3.5 text-sm font-medium text-slate-800 transition hover:bg-slate-50">
                <span>{{ __('messages.more.pin') }}</span>
                <span class="text-slate-400">&rsaquo;</span>
            </a>
        </nav>

        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('messages.more.language') }}</h2>
            <div class="mt-3 grid grid-cols-2 gap-2">
                @foreach ($locales as $localeCode => $localeLabel)
                    <a href="{{ route('locale.switch', $localeCode) }}"
                       @class([
                           'flex items-center gap-2 rounded-xl border px-3 py-2.5 text-sm font-medium transition',
                           'border-indigo-300 bg-indigo-50 text-indigo-700' => app()->getLocale() === $localeCode,
                           'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => app()->getLocale() !== $localeCode,
                       ])>
                        <x-language-flag :locale="$localeCode" />
                        <span class="truncate">{{ $localeLabel }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit"
                    class="w-full rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                {{ __('messages.more.logout') }}
            </button>
        </form>
    </section>
@endsection
