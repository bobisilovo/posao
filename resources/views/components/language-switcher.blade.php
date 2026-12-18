@php
    $locales = config('app.available_locales', []);
    $shortLabels = [
        'sr_Cyrl' => 'Ћир',
        'sr_Latn' => 'Lat',
        'en' => 'EN',
    ];
    $currentLocale = app()->getLocale();
@endphp

<nav aria-label="{{ __('messages.language.label') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5">
    @foreach ($locales as $locale => $label)
        <a href="{{ route('locale.switch', $locale) }}"
           title="{{ $label }}"
           @class([
               'rounded-md px-2 py-1.5 text-xs font-semibold transition',
               'bg-white text-indigo-700 shadow-sm' => $currentLocale === $locale,
               'text-slate-600 hover:text-slate-900' => $currentLocale !== $locale,
           ])
           @if ($currentLocale === $locale) aria-current="true" @endif>
            {{ $shortLabels[$locale] ?? strtoupper($locale) }}
        </a>
    @endforeach
</nav>
