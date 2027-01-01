@extends('layouts.employee')

@section('title', __('messages.notifications.title'))

@section('content')
    <section class="mx-auto w-full max-w-6xl px-4 py-5">
        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('messages.notifications.title') }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __('messages.notifications.subtitle') }}</p>
            </div>
            @if (count($unreadIds) > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        {{ __('messages.notifications.mark_all_read') }}
                    </button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                {{ __('messages.notifications.empty') }}
            </div>
        @else
            <div class="space-y-3">
                @foreach ($notifications as $notification)
                    @php
                        $payload = is_array($notification->data) ? $notification->data : [];
                        $isUnread = in_array($notification->id, $unreadIds, true);
                        $url = $payload['url'] ?? null;
                    @endphp
                    <article @class([
                        'rounded-2xl border p-4 shadow-sm',
                        'border-indigo-200 bg-indigo-50/60' => $isUnread,
                        'border-slate-200 bg-white' => ! $isUnread,
                    ]) data-notification-item>
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-sm font-semibold text-slate-900">
                                {{ $payload['title'] ?? __('messages.notifications.title') }}
                            </h2>
                            @if ($isUnread)
                                <span class="shrink-0 rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-bold uppercase text-white">
                                    {{ __('messages.notifications.unread') }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $payload['message'] ?? '' }}</p>
                        <div class="mt-2 flex items-center justify-between gap-2 text-xs text-slate-400">
                            <span>{{ $notification->created_at?->diffForHumans() }}</span>
                            @if (is_string($url) && $url !== '')
                                <a href="{{ $url }}" class="font-semibold text-indigo-600 hover:text-indigo-500">
                                    {{ __('messages.notifications.open') }} &rarr;
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
