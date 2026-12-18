<section class="relative overflow-hidden">
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-indigo-50 via-white to-slate-50"></div>
    <div class="absolute -top-24 left-1/2 -z-10 h-72 w-72 -translate-x-1/2 rounded-full bg-indigo-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-6xl px-4 py-16 text-center sm:px-6 sm:py-24">
        <span class="inline-flex items-center rounded-full border border-indigo-200 bg-white/80 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-indigo-700">
            {{ __('messages.hero.eyebrow') }}
        </span>

        <h1 class="mt-6 text-4xl font-bold tracking-tight text-slate-900 sm:text-6xl">
            {{ __('messages.hero.title') }}
        </h1>

        <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg">
            {{ __('messages.hero.subtitle') }}
        </p>

        <div class="mt-9 flex flex-wrap items-center justify-center gap-3">
            @auth
                @php($heroUser = auth()->user())
                <a href="{{ route('profile.edit') }}"
                   class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                    {{ __('messages.welcome.profile_button') }}
                </a>
                @if ($heroUser->isStaff() && $heroUser->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')))
                    <a href="{{ route('filament.admin.pages.dashboard') }}"
                       class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-800 transition hover:border-slate-400 hover:bg-slate-50">
                        {{ __('messages.welcome.admin_button') }}
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}"
                   class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                    {{ __('messages.auth.login_submit') }}
                </a>
                <a href="{{ route('register') }}"
                   class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-800 transition hover:border-slate-400 hover:bg-slate-50">
                    {{ __('messages.auth.register_submit') }}
                </a>
            @endauth
        </div>

        <div class="mx-auto mt-14 grid max-w-4xl gap-4 text-left sm:grid-cols-3">
            @foreach ([__('messages.hero.feature_roles'), __('messages.hero.feature_institutions'), __('messages.hero.feature_profile')] as $feature)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <p class="mt-4 text-sm font-medium text-slate-800">{{ $feature }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
