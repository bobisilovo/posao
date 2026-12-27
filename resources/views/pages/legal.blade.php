@extends('layouts.app')

@section('title', $title.' · '.\App\Support\Transliteration::forLocale(config('app.name')))

@section('content')
    <section class="mx-auto w-full max-w-3xl px-4 py-12 sm:px-6 sm:py-16">
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">
                {{ __('messages.brand.tagline') }}
            </p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
            @if (filled($lead))
                <p class="mt-3 text-base leading-relaxed text-slate-600">{{ $lead }}</p>
            @endif

            <div class="mt-8 space-y-7">
                @foreach ($sections as $section)
                    <section>
                        @if (! empty($section['heading']))
                            <h2 class="text-lg font-semibold text-slate-900">{{ $section['heading'] }}</h2>
                        @endif
                        <div class="mt-2 space-y-2 text-sm leading-relaxed text-slate-600">
                            @foreach ($section['paragraphs'] ?? [] as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="mt-10 border-t border-slate-100 pt-5">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-indigo-600 transition hover:text-indigo-500">
                    <span aria-hidden="true">&larr;</span>
                    {{ __('legal.back') }}
                </a>
            </div>
        </article>
    </section>
@endsection
