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
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/85 backdrop-blur">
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
                <x-language-switcher />

                @auth
                    @php($authUser = auth()->user())
                    @if ($authUser->isStaff() && $authUser->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')))
                        <a href="{{ route('filament.admin.pages.dashboard') }}"
                           class="hidden rounded-lg px-3 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-50 sm:inline-flex">
                            {{ __('messages.nav.admin') }}
                        </a>
                    @endif

                    <a href="{{ route('profile.edit') }}"
                       class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                       title="{{ __('messages.nav.profile') }}">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700">
                            {{ mb_substr(\App\Support\Transliteration::forLocale($authUser->first_name), 0, 1) }}{{ mb_substr(\App\Support\Transliteration::forLocale($authUser->last_name), 0, 1) }}
                        </span>
                        <span class="hidden max-w-36 truncate md:inline">{{ \App\Support\Transliteration::forLocale($authUser->full_name) }}</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                            {{ __('messages.nav.logout') }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500">
                        {{ __('messages.nav.login') }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="mx-auto mt-5 w-full max-w-6xl px-4 sm:px-6">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="mx-auto mt-5 w-full max-w-6xl px-4 sm:px-6">
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                {{ session('error') }}
            </div>
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                <div class="max-w-sm">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-slate-900">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold text-white shadow-sm">
                            {{ mb_substr(\App\Support\Transliteration::forLocale(config('app.name')), 0, 1) }}
                        </span>
                        <span class="text-sm font-semibold tracking-tight">{{ \App\Support\Transliteration::forLocale(config('app.name')) }}</span>
                    </a>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">
                        {{ __('messages.brand.tagline') }}
                    </p>
                </div>

                <nav aria-label="{{ __('messages.footer.navigation') }}" class="grid grid-cols-2 gap-x-8 gap-y-2 text-sm sm:flex sm:flex-wrap sm:justify-end sm:gap-x-6 sm:gap-y-2">
                    <a href="{{ route('legal.about') }}" class="text-slate-600 transition hover:text-indigo-600">{{ __('messages.footer.about') }}</a>
                    <a href="{{ route('legal.terms') }}" class="text-slate-600 transition hover:text-indigo-600">{{ __('messages.footer.terms') }}</a>
                    <a href="{{ route('legal.privacy') }}" class="text-slate-600 transition hover:text-indigo-600">{{ __('messages.footer.privacy') }}</a>
                    <a href="{{ route('legal.cookies') }}" class="text-slate-600 transition hover:text-indigo-600">{{ __('messages.footer.cookies') }}</a>
                </nav>
            </div>

            <div class="mt-6 border-t border-slate-100 pt-4 text-xs text-slate-500">
                &copy; {{ date('Y') }} {{ \App\Support\Transliteration::forLocale(config('app.name')) }}. {{ __('messages.footer.rights') }}
            </div>
        </div>
    </footer>
</body>
</html>
