@php
    $locales = config('app.available_locales', []);
    $currentLocale = app()->getLocale();
    $currentLabel = $locales[$currentLocale] ?? strtoupper($currentLocale);
@endphp

<style>
    [data-language-switcher] > summary::-webkit-details-marker { display: none; }
    [data-language-switcher] > summary { list-style: none; }
    [data-language-switcher] a:hover { background: #f8fafc; }
</style>

<nav aria-label="{{ __('messages.language.label') }}"
     style="display:inline-block;margin-inline-end:0.5rem;position:relative;">
    <details data-language-switcher style="position:relative;">
        <summary
            style="display:inline-flex;align-items:center;gap:0.4rem;cursor:pointer;padding:0.4rem 0.6rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.5rem;background:rgba(248,250,252,0.9);color:#334155;font-size:0.8125rem;font-weight:600;line-height:1.2;list-style:none;"
            title="{{ $currentLabel }}">
            <x-language-flag :locale="$currentLocale" />
            <span style="max-width:9rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $currentLabel }}</span>
            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" style="width:0.9rem;height:0.9rem;color:#94a3b8;">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </summary>

        <div style="position:absolute;right:0;z-index:50;margin-top:0.4rem;width:15rem;padding:0.375rem;border:1px solid #e2e8f0;border-radius:0.75rem;background:#ffffff;box-shadow:0 10px 25px rgba(15,23,42,0.12);">
            @foreach ($locales as $locale => $label)
                <a href="{{ route('locale.switch', $locale) }}"
                   title="{{ $label }}"
                   @if ($currentLocale === $locale) aria-current="true" @endif
                   style="display:flex;align-items:center;gap:0.625rem;padding:0.5rem 0.625rem;border-radius:0.5rem;font-size:0.875rem;text-decoration:none;{{ $currentLocale === $locale ? 'background:#eef2ff;color:#4338ca;font-weight:600;' : 'color:#334155;' }}">
                    <x-language-flag :locale="$locale" />
                    <span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $label }}</span>
                    @if ($currentLocale === $locale)
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" style="width:1rem;height:1rem;color:#4f46e5;">
                            <path fill-rule="evenodd" d="M16.704 5.29a.75.75 0 010 1.06l-7.25 7.25a.75.75 0 01-1.06 0l-3.5-3.5a.75.75 0 111.06-1.06l2.97 2.97 6.72-6.72a.75.75 0 011.06 0z" clip-rule="evenodd" />
                        </svg>
                    @endif
                </a>
            @endforeach
        </div>
    </details>
</nav>

<a href="{{ route('home') }}"
   data-admin-home-link
   title="{{ __('messages.nav.home') }}"
   style="display:inline-flex;align-items:center;gap:0.4rem;margin-inline-end:0.5rem;padding:0.4rem 0.6rem;border:1px solid rgba(148,163,184,0.35);border-radius:0.5rem;background:rgba(248,250,252,0.9);color:#334155;font-size:0.8125rem;font-weight:600;line-height:1.2;text-decoration:none;vertical-align:middle;">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" style="width:1rem;height:1rem;flex:none;">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5M5.25 9.75V20a1 1 0 0 0 1 1h4.5v-5.25h2.5V21h4.5a1 1 0 0 0 1-1V9.75" />
    </svg>
    <span>{{ __('messages.nav.home') }}</span>
</a>
