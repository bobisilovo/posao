@php
    $employee = auth()->user();
    $activity = $activeSession?->activity_status;
    $activeLocation = $activeSession?->locationSummary();
    $activeAccuracy = $activeSession?->accuracyValue();
    $activeNoteLines = $activeSession?->activityNoteLines() ?? [];
    $institutionName = $employee->institution
        ? \App\Support\Transliteration::forLocale($employee->institution->name)
        : null;
    $statusClasses = match ($activeSession?->approval_status) {
        \App\Enums\WorkSessionStatus::Pending => 'bg-amber-100 text-amber-800',
        \App\Enums\WorkSessionStatus::Approved => 'bg-emerald-100 text-emerald-800',
        \App\Enums\WorkSessionStatus::Rejected => 'bg-rose-100 text-rose-800',
        default => 'bg-slate-100 text-slate-700',
    };
    $activityClasses = match ($activity) {
        \App\Enums\WorkActivityStatus::OnBreak => 'bg-amber-100 text-amber-800',
        \App\Enums\WorkActivityStatus::OnErrand => 'bg-sky-100 text-sky-800',
        \App\Enums\WorkActivityStatus::Finished => 'bg-slate-100 text-slate-700',
        default => 'bg-emerald-100 text-emerald-800',
    };
@endphp

<section class="mx-auto w-full max-w-6xl px-4 py-5 sm:px-6 sm:py-8">
    <div class="mb-5">
        <p class="text-sm font-medium text-indigo-600">
            {{ __('messages.work.greeting', ['name' => \App\Support\Transliteration::forLocale($employee->first_name)]) }}
        </p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ __('messages.work.title') }}</h1>
        @if ($institutionName)
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.work.institution', ['name' => $institutionName]) }}</p>
        @endif
    </div>

    @if ($activeSession)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                    {{ $activeSession->approval_status->getLabel() }}
                </span>
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $activityClasses }}">
                    {{ $activeSession->activity_status->getLabel() }}
                </span>
            </div>

            @php
                $pauseIntervals = collect($activeSession->activityPeriods())
                    ->map(fn (array $period): array => [
                        'start' => $period['started_at']->toIso8601String(),
                        'end' => $period['ended_at']?->toIso8601String(),
                    ])
                    ->values()
                    ->all();
                $currentActivityPeriod = collect($activeSession->activityPeriods())
                    ->first(fn (array $period): bool => $period['ended_at'] === null);
                $isOnBreak = $activeSession->activity_status === \App\Enums\WorkActivityStatus::OnBreak;
                $isOnErrand = $activeSession->activity_status === \App\Enums\WorkActivityStatus::OnErrand;
            @endphp
            <div class="mt-6 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('messages.work.work_time') }}</p>
                <p data-work-timer
                   data-started-at="{{ $activeSession->arrived_at->toIso8601String() }}"
                   data-pause-intervals='@json($pauseIntervals)'
                   class="mt-2 font-mono text-5xl font-bold tracking-tight text-slate-900 sm:text-6xl">
                    {{ gmdate('H:i:s', $activeSession->workingSeconds()) }}
                </p>

                @if ($currentActivityPeriod !== null && ($isOnBreak || $isOnErrand))
                    <div class="mt-3 inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ $isOnBreak ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800' }}">
                        <span>{{ $activeSession->activity_status->getLabel() }}</span>
                        <span data-activity-timer
                              data-started-at="{{ $currentActivityPeriod['started_at']->toIso8601String() }}"
                              class="font-mono text-sm font-bold">00:00:00</span>
                    </div>
                @endif

                <p class="mt-2 text-xs font-medium text-slate-500">
                    {{ __('messages.work.break_total', ['duration' => gmdate('H:i', $activeSession->breakSeconds())]) }}
                    &middot;
                    {{ __('messages.work.errand_total', ['duration' => gmdate('H:i', $activeSession->errandSeconds())]) }}
                </p>
                <p class="mt-3 text-sm text-slate-600">
                    {{ __('messages.work.arrived_at', ['time' => $activeSession->arrived_at->format('H:i')]) }}
                    &middot;
                    {{ __('messages.work.arrived_with', ['with' => $activeSession->arrived_alone ? __('messages.work.alone') : \App\Support\Transliteration::forLocale($activeSession->arrivedWithSummary() ?? '')]) }}
                </p>
                @if ($activeLocation !== '-')
                    <div class="mx-auto mt-3 max-w-md rounded-lg bg-slate-50 px-3 py-2 text-left text-xs text-slate-700">
                        @if ($activeSession->workSiteNameLabel())
                            <p class="mb-0.5"><span class="font-semibold">{{ __('messages.work.location.site_label') }}:</span> {{ $activeSession->workSiteNameLabel() }}</p>
                        @endif
                        @if ($activeSession->selectedAddressLabel())
                            <p><span class="font-semibold">{{ __('messages.work.location.selected_address_label') }}:</span> {{ $activeSession->selectedAddressLabel() }}</p>
                        @endif
                        @if ($activeSession->usesAddressCorrection() && $activeSession->detectedAddressLabel())
                            <p class="mt-0.5"><span class="font-semibold">{{ __('messages.work.location.detected_address_label') }}:</span> {{ $activeSession->detectedAddressLabel() }}</p>
                        @endif
                        @if (! $activeSession->selectedAddressLabel() && ! $activeSession->detectedAddressLabel())
                            <p class="break-all">{{ $activeLocation }}</p>
                        @endif
                        @if ($activeAccuracy !== null)
                            <p class="mt-0.5 text-slate-500">{{ __('messages.work.location.accuracy', ['meters' => $activeAccuracy]) }}</p>
                        @endif
                    </div>
                @endif
                @if ($activeNoteLines !== [])
                    <div class="mx-auto mt-3 max-w-md rounded-lg bg-slate-50 px-3 py-2 text-left text-xs text-slate-700">
                        <p class="font-semibold">{{ __('messages.work.day_note.title') }}</p>
                        <ul class="mt-1 space-y-0.5">
                            @foreach ($activeNoteLines as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="mt-5 space-y-2 text-center text-sm">
                @if ($activeSession->isPending())
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-amber-800">{{ __('messages.work.pending_notice') }}</p>
                @else
                    <p class="rounded-lg bg-emerald-50 px-3 py-2 text-emerald-800">{{ __('messages.work.approved_notice') }}</p>
                @endif

                @if ($activity)
                    <p class="text-slate-600">{{ __('messages.work.activity_notice.'.$activity->value) }}</p>
                @endif
            </div>

            <div class="mt-6 grid gap-2.5 sm:grid-cols-3">
                @php
                    $errandTarget = $activity === \App\Enums\WorkActivityStatus::OnErrand ? \App\Enums\WorkActivityStatus::Working : \App\Enums\WorkActivityStatus::OnErrand;
                @endphp
                <form method="POST" action="{{ route('work.activity', $activeSession) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="activity" value="{{ $errandTarget->value }}">
                    <button type="submit"
                            class="w-full rounded-xl border px-4 py-3 text-sm font-semibold transition {{ $activity === \App\Enums\WorkActivityStatus::OnErrand ? 'border-sky-300 bg-sky-50 text-sky-800 hover:bg-sky-100' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50' }}">
                        {{ $activity === \App\Enums\WorkActivityStatus::OnErrand ? __('messages.work.actions.errand_return') : __('messages.work.actions.errand_go') }}
                    </button>
                </form>

                @php
                    $breakTarget = $activity === \App\Enums\WorkActivityStatus::OnBreak ? \App\Enums\WorkActivityStatus::Working : \App\Enums\WorkActivityStatus::OnBreak;
                @endphp
                <form method="POST" action="{{ route('work.activity', $activeSession) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="activity" value="{{ $breakTarget->value }}">
                    <button type="submit"
                            class="w-full rounded-xl border px-4 py-3 text-sm font-semibold transition {{ $activity === \App\Enums\WorkActivityStatus::OnBreak ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50' }}">
                        {{ $activity === \App\Enums\WorkActivityStatus::OnBreak ? __('messages.work.actions.break_return') : __('messages.work.actions.break_go') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('work.activity', $activeSession) }}"
                      data-confirm="{{ __('messages.work.actions.confirm_finish') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="activity" value="{{ \App\Enums\WorkActivityStatus::Finished->value }}">
                    <button type="submit"
                            class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                        {{ __('messages.work.actions.finish') }}
                    </button>
                </form>
            </div>
        </div>
    @else
        @if ($latestSession?->isRejected())
            <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-900">
                <h2 class="text-base font-semibold">{{ __('messages.work.rejected_title') }}</h2>
                <p class="mt-2 font-medium">{{ __('messages.work.rejected_reason_label') }}</p>
                <p class="mt-1 whitespace-pre-line">{{ $latestSession->rejection_reason }}</p>
                <p class="mt-3 text-xs text-rose-700">
                    {{ __('messages.work.arrived_at', ['time' => $latestSession->arrived_at->format('H:i')]) }}
                    &middot;
                    {{ __('messages.work.rejected_help') }}
                </p>
            </div>
        @elseif ($latestSession?->isFinished())
            <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-700 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">{{ __('messages.work.finished_title') }}</h2>
                <p class="mt-1">
                    {{ __('messages.work.finished_summary', ['time' => $latestSession->finished_at?->format('H:i') ?? '-']) }}
                </p>
            </div>
        @endif

        @if ($showStartForm)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ __('messages.work.start_title') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('messages.work.start_subtitle') }}</p>

                @if ($errors->any())
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('work.store') }}" id="work-arrival-form"
                      data-work-arrival-form
                      data-check-url="{{ route('work.location.check') }}"
                      data-address-check-url="{{ route('work.location.address') }}"
                      data-companion-search-url="{{ route('employees.search') }}"
                      data-google-key="{{ $googleBrowserKey }}"
                      data-workplace-lat="{{ $institution?->latitude }}"
                      data-workplace-lng="{{ $institution?->longitude }}"
                      data-locale="{{ app()->getLocale() }}"
                      class="mt-5 space-y-5">
                    @csrf
                    <input type="hidden" name="location_mode" value="{{ old('location_mode', 'gps') }}" data-location-mode>
                    <input type="hidden" name="location_confirmed" value="0" data-location-confirmed>

                    <div data-companions-field>
                        <label for="companion_search" class="block text-sm font-medium text-slate-700">
                            {{ __('messages.work.fields.arrived_with') }}
                        </label>
                        <div class="mt-1.5 flex gap-2">
                            <input id="companion_search" type="text"
                                   autocomplete="off"
                                   placeholder="{{ __('messages.work.fields.companion_search_placeholder') }}"
                                   data-companion-search
                                   @disabled(old('arrived_alone'))
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            <button type="button" data-arrived-alone-toggle
                                    class="shrink-0 rounded-lg border px-4 py-2 text-sm font-semibold transition {{ old('arrived_alone') ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                                {{ __('messages.work.actions.alone') }}
                            </button>
                        </div>
                        <input type="hidden" name="arrived_with" value="{{ old('arrived_with') }}" data-arrived-with>
                        <input type="hidden" name="arrived_alone" value="{{ old('arrived_alone') ? '1' : '0' }}" data-arrived-alone>
                        <div class="mt-2 hidden overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm" data-companion-results></div>
                        <div class="mt-2 flex flex-wrap gap-2" data-companion-selected></div>
                        <p class="mt-1.5 text-xs text-slate-500">{{ __('messages.work.fields.companion_help') }}</p>
                        @error('arrived_with')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('companions')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4" data-location-panel>
                        <h3 class="text-sm font-semibold text-slate-900">{{ __('messages.work.location.title') }}</h3>
                        <p class="mt-2 text-sm text-slate-600" data-location-status>
                            {{ __('messages.work.location.requesting') }}
                        </p>

                        <div class="mt-3 hidden space-y-1 text-sm text-slate-700" data-location-details>
                            <p class="hidden text-xs font-semibold text-indigo-700" data-location-site></p>
                            <p class="font-medium text-slate-900" data-detected-address></p>
                            <p class="text-xs break-all text-slate-500" data-location-coordinates></p>
                            <p class="text-xs text-slate-500" data-location-accuracy></p>
                            <p class="text-xs font-medium text-emerald-700" data-location-distance></p>
                        </div>

                        <div class="mt-3 hidden" data-location-actions>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" data-location-accurate
                                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                                    {{ __('messages.work.location.accurate') }}
                                </button>
                                <button type="button" data-location-edit
                                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                    {{ __('messages.work.location.not_accurate') }}
                                </button>
                            </div>
                        </div>

                        <div class="mt-3 hidden space-y-3 rounded-lg border border-slate-200 bg-white p-4" data-location-correction>
                            <p class="text-xs leading-relaxed text-slate-500">{{ __('messages.work.location.address_correction_help') }}</p>
                            <div>
                                <label for="selected_address" class="block text-sm font-medium text-slate-700">
                                    {{ __('messages.work.location.address_input_label') }}
                                </label>
                                <input id="selected_address" name="selected_address" type="text"
                                       value="{{ old('selected_address') }}"
                                       maxlength="255" autocomplete="off"
                                       placeholder="{{ __('messages.work.location.address_input_placeholder') }}"
                                       data-selected-address
                                       class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('selected_address') border-rose-400 @enderror">
                                @error('selected_address')
                                    <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" data-verify-address
                                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                                    {{ __('messages.work.location.verify_address') }}
                                </button>
                                <button type="button" data-use-detected class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                    {{ __('messages.work.location.use_detected') }}
                                </button>
                            </div>
                            <p class="hidden text-sm font-medium" data-address-result></p>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" data-location-retry
                                    class="hidden rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                {{ __('messages.work.actions.retry_location') }}
                            </button>
                            <button type="button" data-location-manual
                                    class="hidden rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                {{ __('messages.work.actions.manual_location') }}
                            </button>
                        </div>

                        <p class="mt-3 hidden text-sm font-medium text-emerald-700" data-location-confirmed-message></p>
                    </div>

                    <input type="hidden" name="detected_latitude" value="{{ old('detected_latitude') }}" data-detected-latitude>
                    <input type="hidden" name="detected_longitude" value="{{ old('detected_longitude') }}" data-detected-longitude>
                    <input type="hidden" name="location_accuracy" value="{{ old('location_accuracy') }}" data-location-accuracy-input>

                    @error('detected_latitude')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                    @error('detected_longitude')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                    @error('location')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                    @error('location_confirmed')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" data-submit-arrival disabled
                                class="flex-1 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-50">
                            {{ __('messages.work.actions.submit_arrival') }}
                        </button>
                        <a href="{{ route('home') }}"
                           class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            {{ __('messages.profile.back') }}
                        </a>
                    </div>
                </form>

                @php
                    $workArrivalTranslations = [
                        'requesting' => __('messages.work.location.requesting'),
                        'checking' => __('messages.work.location.checking'),
                        'found' => __('messages.work.location.found'),
                        'unavailable' => __('messages.work.location.unavailable'),
                        'coordinates' => __('messages.work.location.coordinates', ['coordinates' => '__COORDS__']),
                        'accuracy' => __('messages.work.location.accuracy', ['meters' => '__METERS__']),
                        'distance' => __('messages.work.location.distance', ['distance' => '__DISTANCE__', 'allowed' => '__ALLOWED__']),
                        'noAddress' => __('messages.work.location.no_address'),
                        'blocked' => __('messages.work.location.outside_radius', ['distance' => '__DISTANCE__', 'allowed' => '__ALLOWED__']),
                        'checkingAddress' => __('messages.work.location.checking_address'),
                        'confirmedAddress' => __('messages.work.location.confirmed_address', ['address' => '__ADDRESS__']),
                        'confirmDetected' => __('messages.work.location.confirmed_address', ['address' => '__ADDRESS__']),
                        'locationRequired' => __('messages.work.errors.location_required'),
                        'addressRequired' => __('messages.work.location.address_required'),
                        'addressNotFound' => __('messages.work.location.address_not_found'),
                        'manualFallback' => __('messages.work.location.manual_fallback'),
                        'permissionDenied' => __('messages.work.location.permission_denied'),
                        'manualAddressRecorded' => __('messages.work.location.manual_address_recorded'),
                        'siteLabel' => __('messages.work.location.site_label'),
                        'siteValue' => __('messages.work.location.site_value', ['site' => '__SITE__']),
                        'noSiteMatched' => __('messages.work.location.no_site_matched'),
                        'companionSearching' => __('messages.work.fields.companion_searching'),
                        'companionEmpty' => __('messages.work.fields.companion_empty'),
                        'removeCompanion' => __('messages.work.fields.remove_companion'),
                    ];
                @endphp
                <script type="application/json" id="work-arrival-translations">{!! json_encode($workArrivalTranslations, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm sm:p-7">
                <form method="GET" action="{{ route('home') }}">
                    <button type="submit" name="start" value="1"
                            class="w-full rounded-2xl bg-indigo-600 px-6 py-5 text-lg font-bold text-white shadow-sm transition hover:bg-indigo-500">
                        {{ __('messages.work.actions.arrived') }}
                    </button>
                </form>
            </div>
        @endif
    @endif

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" data-arrival-history>
        <h2 class="text-lg font-bold tracking-tight text-slate-900">{{ __('messages.work.history.title') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('messages.work.history.subtitle') }}</p>

        @if ($arrivalHistory->isEmpty())
            <p class="mt-4 text-sm text-slate-500">{{ __('messages.work.history.empty') }}</p>
        @else
            <ul class="mt-4 divide-y divide-slate-200">
                @foreach ($arrivalHistory as $historySession)
                    @php
                        $historyStatusClasses = match ($historySession->approval_status) {
                            \App\Enums\WorkSessionStatus::Pending => 'bg-amber-100 text-amber-800',
                            \App\Enums\WorkSessionStatus::Approved => 'bg-emerald-100 text-emerald-800',
                            \App\Enums\WorkSessionStatus::Rejected => 'bg-rose-100 text-rose-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <li class="py-3 first:pt-0 last:pb-0" data-arrival-history-item>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">
                                    {{ $historySession->arrived_at->format('d.m.Y H:i') }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ __('messages.work.arrived_with', ['with' => $historySession->arrived_alone ? __('messages.work.alone') : \App\Support\Transliteration::forLocale($historySession->arrivedWithSummary() ?? '')]) }}
                                    @if ($historySession->finished_at)
                                        &middot;
                                        {{ __('messages.work.history.finished_at') }}: {{ $historySession->finished_at->format('H:i') }}
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $historyStatusClasses }}">
                                {{ $historySession->approval_status->getLabel() }}
                            </span>
                        </div>

                        @php
                            $historyLocation = $historySession->locationSummary();
                            $historyAccuracy = $historySession->accuracyValue();
                            $historyNoteLines = $historySession->activityNoteLines();
                        @endphp
                        @if ($historyLocation !== '-')
                            <div class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                                @if ($historySession->workSiteNameLabel())
                                    <p><span class="font-semibold">{{ __('messages.work.location.site_label') }}:</span> {{ $historySession->workSiteNameLabel() }}</p>
                                @endif
                                <p><span class="font-semibold">{{ __('messages.work.location.label') }}:</span> {{ $historyLocation }}</p>
                                @if ($historySession->usesAddressCorrection() && $historySession->detectedAddressLabel())
                                    <p class="mt-0.5"><span class="font-semibold">{{ __('messages.work.location.detected_address_label') }}:</span> {{ $historySession->detectedAddressLabel() }}</p>
                                @endif
                                @if ($historyAccuracy !== null)
                                    <p class="mt-0.5 text-slate-500">{{ __('messages.work.location.accuracy', ['meters' => $historyAccuracy]) }}</p>
                                @endif
                            </div>
                        @endif
                        @if ($historyNoteLines !== [])
                            <div class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                                <p class="font-semibold">{{ __('messages.work.day_note.title') }}</p>
                                <ul class="mt-1 space-y-0.5">
                                    @foreach ($historyNoteLines as $line)
                                        <li>{{ $line }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($historySession->isRejected() && $historySession->rejection_reason)
                            <p class="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-900">
                                <span class="font-semibold">{{ __('messages.work.history.rejection_reason') }}:</span>
                                {{ $historySession->rejection_reason }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
