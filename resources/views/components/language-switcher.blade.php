@php
    $locales = config('app.available_locales', []);
    $currentLocale = app()->getLocale();
    $currentLabel = $locales[$currentLocale] ?? strtoupper($currentLocale);
@endphp

<nav aria-label="{{ __('messages.language.label') }}">
    <details class="relative" data-language-switcher>
        <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition marker:content-none hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-200 [&::-webkit-details-marker]:hidden">
            <x-language-flag :locale="$currentLocale" />
            <span class="hidden max-w-36 truncate sm:inline">{{ $currentLabel }}</span>
            <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </summary>

        <div class="absolute right-0 z-50 mt-2 w-60 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
            @foreach ($locales as $locale => $label)
                <a href="{{ route('locale.switch', $locale) }}"
                   title="{{ $label }}"
                   @class([
                       'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm transition',
                       'bg-indigo-50 font-semibold text-indigo-700' => $currentLocale === $locale,
                       'text-slate-700 hover:bg-slate-50' => $currentLocale !== $locale,
                   ])
                   @if ($currentLocale === $locale) aria-current="true" @endif>
                    <x-language-flag :locale="$locale" />
                    <span class="flex-1 truncate">{{ $label }}</span>
                    @if ($currentLocale === $locale)
                        <svg class="h-4 w-4 text-indigo-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.704 5.29a.75.75 0 010 1.06l-7.25 7.25a.75.75 0 01-1.06 0l-3.5-3.5a.75.75 0 111.06-1.06l2.97 2.97 6.72-6.72a.75.75 0 011.06 0z" clip-rule="evenodd" />
                        </svg>
                    @endif
                </a>
            @endforeach
        </div>
    </details>
</nav>
