<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('icons/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Posao">
    <title>@yield('title', \App\Support\Transliteration::forLocale(config('app.name')))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $layoutUser = auth()->user();
    $layoutUnread = $layoutUser instanceof \App\Models\User ? $layoutUser->unreadNotifications()->count() : 0;
    $layoutOpenTasks = $layoutUser instanceof \App\Models\User
        ? $layoutUser->assignedTasks()->where('status', '!=', \App\Enums\TaskStatus::Completed->value)->count()
        : 0;
    $tabBase = 'flex flex-col items-center justify-center gap-0.5 rounded-xl px-2 py-1.5 text-[11px] font-semibold transition';
    $tabActive = 'bg-indigo-50 text-indigo-700';
    $tabIdle = 'text-slate-500 hover:bg-slate-50 hover:text-slate-800';
@endphp
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" data-pin-user="{{ $layoutUser?->getKey() }}">
    <div data-pin-protected class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
            <div class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-slate-900">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white shadow-sm">
                        {{ mb_substr(\App\Support\Transliteration::forLocale(config('app.name')), 0, 1) }}
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="text-base font-semibold tracking-tight">{{ \App\Support\Transliteration::forLocale(config('app.name')) }}</span>
                        <span class="hidden text-xs text-slate-500 sm:block">{{ __('messages.brand.tagline') }}</span>
                    </span>
                </a>
                <div class="flex items-center gap-2 sm:gap-3">
                    <div class="hidden sm:block">
                        <x-language-switcher />
                    </div>
                    <a href="{{ route('notifications.index') }}"
                       class="relative flex h-9 w-9 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100"
                       title="{{ __('messages.notifications.title') }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.85 23.85 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                        </svg>
                        @if ($layoutUnread > 0)
                            <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $layoutUnread > 9 ? '9+' : $layoutUnread }}</span>
                        @endif
                    </a>
                    <a href="{{ route('more.index') }}"
                       class="inline-flex items-center gap-2 rounded-lg px-1.5 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                       title="{{ __('messages.more.profile') }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700">
                            {{ mb_substr(\App\Support\Transliteration::forLocale((string) $layoutUser?->first_name), 0, 1) }}{{ mb_substr(\App\Support\Transliteration::forLocale((string) $layoutUser?->last_name), 0, 1) }}
                        </span>
                        <span class="hidden max-w-36 truncate md:inline">{{ \App\Support\Transliteration::forLocale((string) $layoutUser?->full_name) }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:inline">
                        @csrf
                        <button type="submit"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                            {{ __('messages.nav.logout') }}
                        </button>
                    </form>
                </div>
            </div>
        </header>

        @if (session('status'))
            <div class="mx-auto mt-4 w-full max-w-6xl px-4 sm:px-6">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="mx-auto mt-4 w-full max-w-6xl px-4 sm:px-6">
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        <main class="flex-1 pb-24">
            @yield('content')
        </main>

        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_16px_rgba(15,23,42,0.06)] backdrop-blur"
             aria-label="{{ __('messages.nav.main') }}">
            <div class="mx-auto grid max-w-6xl grid-cols-5 gap-1 px-2 py-1.5 sm:px-6">
                <a href="{{ route('home') }}" @class([$tabBase, request()->routeIs('home') ? $tabActive : $tabIdle]) @if (request()->routeIs('home')) aria-current="page" @endif>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ __('messages.nav.records') }}</span>
                </a>
                <a href="{{ route('tasks.index') }}" @class([$tabBase, request()->routeIs('tasks.*') ? $tabActive : $tabIdle]) @if (request()->routeIs('tasks.*')) aria-current="page" @endif>
                    <span class="relative">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        @if ($layoutOpenTasks > 0)
                            <span class="absolute -right-2 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-indigo-600 px-1 text-[9px] font-bold text-white">{{ $layoutOpenTasks > 9 ? '9+' : $layoutOpenTasks }}</span>
                        @endif
                    </span>
                    <span>{{ __('messages.nav.tasks') }}</span>
                </a>
                <a href="{{ route('absences.index') }}" @class([$tabBase, request()->routeIs('absences.*') ? $tabActive : $tabIdle]) @if (request()->routeIs('absences.*')) aria-current="page" @endif>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                    </svg>
                    <span>{{ __('messages.nav.absences') }}</span>
                </a>
                <a href="{{ route('report.index') }}" @class([$tabBase, request()->routeIs('report.*') ? $tabActive : $tabIdle]) @if (request()->routeIs('report.*')) aria-current="page" @endif>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
                    </svg>
                    <span>{{ __('messages.nav.report') }}</span>
                </a>
                <a href="{{ route('more.index') }}" @class([$tabBase, request()->routeIs('more.*') || request()->routeIs('notifications.*') || request()->routeIs('history.*') || request()->routeIs('profile.*') ? $tabActive : $tabIdle]) @if (request()->routeIs('more.*')) aria-current="page" @endif>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                    <span>{{ __('messages.nav.more') }}</span>
                </a>
            </div>
        </nav>
    </div>

    <div data-pin-lock
         hidden
         class="fixed inset-0 z-50 flex flex-col items-center justify-center gap-4 bg-slate-900/95 px-6 text-white"
         data-wrong-message="{{ __('messages.pin.wrong') }}">
        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-600 text-2xl font-bold shadow-lg">
            {{ mb_substr(\App\Support\Transliteration::forLocale(config('app.name')), 0, 1) }}
        </div>
        <h1 class="text-lg font-semibold">{{ __('messages.pin.unlock_title') }}</h1>
        <input type="password" inputmode="numeric" autocomplete="off" maxlength="6" minlength="4" pattern="[0-9]*"
               data-pin-unlock-input
               class="w-48 rounded-xl border border-slate-600 bg-slate-800 px-4 py-3 text-center text-2xl tracking-[0.4em] text-white outline-none focus:border-indigo-400"
               aria-label="{{ __('messages.pin.title') }}">
        <p data-pin-unlock-error class="hidden text-sm text-rose-300"></p>
        <button type="button" data-pin-unlock-button
                class="w-48 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
            {{ __('messages.pin.unlock') }}
        </button>
        <form method="POST" action="{{ route('logout') }}" data-pin-logout>
            @csrf
            <button type="submit" class="text-xs font-medium text-slate-300 underline underline-offset-4 hover:text-white">
                {{ __('messages.pin.forgot') }}
            </button>
        </form>
    </div>

    <script type="application/json" id="pin-translations">{!! json_encode([
        'wrong' => __('messages.pin.wrong'),
        'mismatch' => __('messages.pin.mismatch'),
        'invalid' => __('messages.pin.invalid'),
        'enabled' => __('messages.pin.enabled'),
        'disabled' => __('messages.pin.disabled'),
        'saved' => __('messages.pin.saved'),
        'removed' => __('messages.pin.removed'),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @stack('scripts')
</body>
</html>
