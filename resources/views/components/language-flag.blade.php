@props(['locale'])

@php
    $country = config('app.locale_countries', [])[$locale] ?? null;
    $clipId = 'flag-clip-'.str_replace('.', '', uniqid('', true));
@endphp

<span aria-hidden="true"
      data-language-flag="{{ $country ?? 'unknown' }}"
      style="display:inline-flex;align-items:center;justify-content:center;width:1.35rem;height:0.95rem;flex:none;overflow:hidden;border-radius:2px;box-shadow:0 0 0 1px rgba(15,23,42,0.14);line-height:0;">
    @switch($country)
        @case('rs')
            <svg viewBox="0 0 30 20" role="presentation" style="display:block;width:100%;height:100%;">
                <rect width="30" height="6.67" fill="#C6363C" />
                <rect y="6.67" width="30" height="6.67" fill="#0C4076" />
                <rect y="13.33" width="30" height="6.67" fill="#FFFFFF" />
                <g transform="translate(7 3.5)">
                    <path d="M2 0h5v5c0 3-2.5 5-2.5 5S2 8 2 5V0z" fill="#FFFFFF" stroke="#C6363C" stroke-width="0.7" />
                    <path d="M4.5 2v5M2 4.2h5" stroke="#C6363C" stroke-width="0.8" />
                </g>
            </svg>
            @break

        @case('gb')
            <svg viewBox="0 0 60 30" role="presentation" style="display:block;width:100%;height:100%;">
                <clipPath id="{{ $clipId }}">
                    <path d="M0,0 v30 h60 v-30 z" />
                </clipPath>
                <g clip-path="url(#{{ $clipId }})">
                    <path d="M0,0 v30 h60 v-30 z" fill="#012169" />
                    <path d="M0,0 L60,30 M60,0 L0,30" stroke="#FFFFFF" stroke-width="6" />
                    <path d="M0,0 L60,30 M60,0 L0,30" stroke="#C8102E" stroke-width="2.4" />
                    <path d="M30,0 v30 M0,15 h60" stroke="#FFFFFF" stroke-width="10" />
                    <path d="M30,0 v30 M0,15 h60" stroke="#C8102E" stroke-width="6" />
                </g>
            </svg>
            @break

        @case('fr')
            <svg viewBox="0 0 30 20" role="presentation" style="display:block;width:100%;height:100%;">
                <rect width="10" height="20" fill="#0055A4" />
                <rect x="10" width="10" height="20" fill="#FFFFFF" />
                <rect x="20" width="10" height="20" fill="#EF4135" />
            </svg>
            @break

        @case('de')
            <svg viewBox="0 0 30 20" role="presentation" style="display:block;width:100%;height:100%;">
                <rect width="30" height="6.67" fill="#000000" />
                <rect y="6.67" width="30" height="6.67" fill="#DD0000" />
                <rect y="13.33" width="30" height="6.67" fill="#FFCE00" />
            </svg>
            @break

        @case('pt')
            <svg viewBox="0 0 30 20" role="presentation" style="display:block;width:100%;height:100%;">
                <rect width="12" height="20" fill="#006600" />
                <rect x="12" width="18" height="20" fill="#FF0000" />
                <circle cx="12" cy="10" r="3.6" fill="#FFFF00" stroke="#FFFFFF" stroke-width="0.5" />
                <circle cx="12" cy="10" r="2.1" fill="#FF0000" />
            </svg>
            @break

        @default
            <span style="font-size:0.65rem;font-weight:700;color:#475569;">{{ strtoupper($locale) }}</span>
    @endswitch
</span>
