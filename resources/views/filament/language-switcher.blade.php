@php
    $locales = config('app.available_locales', []);
    $shortLabels = [
        'sr_Cyrl' => 'Ћир',
        'sr_Latn' => 'Lat',
        'en' => 'EN',
    ];
    $currentLocale = app()->getLocale();
@endphp

<nav aria-label="{{ __('messages.language.label') }}"
     style="display:inline-flex;align-items:center;gap:2px;margin-inline-end:0.5rem;padding:2px;border:1px solid rgba(148,163,184,0.35);border-radius:0.5rem;background:rgba(248,250,252,0.9);">
    @foreach ($locales as $locale => $label)
        <a href="{{ route('locale.switch', $locale) }}"
           title="{{ $label }}"
           style="padding:4px 8px;border-radius:0.375rem;font-size:0.75rem;font-weight:600;line-height:1;text-decoration:none;transition:background-color 150ms,color 150ms;{{ $currentLocale === $locale ? 'background:#ffffff;color:#4338ca;box-shadow:0 1px 2px rgba(15,23,42,0.12);' : 'color:#475569;' }}"
           @if ($currentLocale === $locale) aria-current="true" @endif>
            {{ $shortLabels[$locale] ?? strtoupper($locale) }}
        </a>
    @endforeach
</nav>
