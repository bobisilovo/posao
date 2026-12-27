@php
    $employee = auth()->user();
    $activity = $activeSession?->activity_status;
    $activeLocation = $activeSession?->locationSummary();
    $activeManualAddress = $activeSession?->usesManualLocation()
        ? trim(\App\Support\Transliteration::forLocale($activeSession->manual_street).' '.$activeSession->manual_house_number)
        : null;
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

<section class="mx-auto w-full max-w-2xl px-4 py-8 sm:px-6 sm:py-12">
    <div class="mb-5">
        <p class="text-sm font-medium text-indigo-600">
            {{ __('messages.work.greeting', ['name' => \App\Support\Transliteration::forLocale($employee->first_name)]) }}
        </p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">{{ __('messages.work.title') }}</h1>
        @if ($institutionName)
            <p class="mt-1 text-sm text-slate-600">{{ __('messages.work.institution', ['name' => $institutionName]) }}</p>
        @endif
    </div>

    @if ($activeSession)
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                    {{ $activeSession->approval_status->getLabel() }}
                </span>
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $activityClasses }}">
                    {{ $activeSession->activity_status->getLabel() }}
                </span>
            </div>

            <div class="mt-6 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('messages.work.elapsed') }}</p>
                <p data-work-timer
                   data-started-at="{{ $activeSession->arrived_at->toIso8601String() }}"
                   class="mt-2 font-mono text-5xl font-bold tracking-tight text-slate-900 sm:text-6xl">
                    {{ gmdate('H:i:s', $activeSession->elapsedSeconds()) }}
                </p>
                <p class="mt-3 text-sm text-slate-600">
                    {{ __('messages.work.arrived_at', ['time' => $activeSession->arrived_at->format('H:i')]) }}
                    &middot;
                    {{ __('messages.work.arrived_with', ['with' => $activeSession->arrived_alone ? __('messages.work.alone') : \App\Support\Transliteration::forLocale($activeSession->arrived_with)]) }}
                </p>
                @if ($activeSession->usesManualLocation())
                    <p class="mx-auto mt-3 inline-block rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                        {{ __('messages.work.location.manual_summary', ['address' => $activeManualAddress]) }}
                    </p>
                @elseif ($activeLocation !== '-')
                    <p class="mx-auto mt-3 inline-block rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                        <span class="font-semibold">{{ __('messages.work.location.label') }}:</span>
                        {{ $activeLocation }}
                        @if ($activeAccuracy !== null)
                            &middot; {{ __('messages.work.location.accuracy', ['meters' => $activeAccuracy]) }}
                        @endif
                    </p>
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

            <div class="mt-6 grid gap-3 sm:grid-cols-3">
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
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ __('messages.work.start_title') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('messages.work.start_subtitle') }}</p>

                @if ($errors->any())
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('work.store') }}" id="work-arrival-form"
                      data-work-arrival-form
                      data-meters-per-street="{{ \App\Support\LocationAdjuster::METERS_PER_STREET }}"
                      data-meters-per-number="{{ \App\Support\LocationAdjuster::METERS_PER_NUMBER }}"
                      class="mt-5 space-y-5">
                    @csrf
                    <input type="hidden" name="location_mode" value="{{ old('location_mode', 'gps') }}" data-location-mode>
                    <input type="hidden" name="location_confirmed" value="0" data-location-confirmed>

                    <div>
                        <label for="arrived_with" class="block text-sm font-medium text-slate-700">
                            {{ __('messages.work.fields.arrived_with') }}
                        </label>
                        <div class="mt-1.5 flex gap-2">
                            <input id="arrived_with" name="arrived_with" type="text"
                                   value="{{ old('arrived_with') }}"
                                   maxlength="255" autocomplete="off"
                                   placeholder="{{ __('messages.work.fields.arrived_with_placeholder') }}"
                                   data-arrived-with
                                   @disabled(old('arrived_alone'))
                                   class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('arrived_with') border-rose-400 @enderror">
                            <button type="button" data-arrived-alone-toggle
                                    class="shrink-0 rounded-lg border px-4 py-2 text-sm font-semibold transition {{ old('arrived_alone') ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                                {{ __('messages.work.actions.alone') }}
                            </button>
                        </div>
                        <input type="hidden" name="arrived_alone" value="{{ old('arrived_alone') ? '1' : '0' }}" data-arrived-alone>
                        @error('arrived_with')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4" data-location-panel>
                        <h3 class="text-sm font-semibold text-slate-900">{{ __('messages.work.location.title') }}</h3>
                        <p @class(['mt-2 text-sm text-slate-600', 'hidden' => old('location_mode') === 'manual']) data-location-status>
                            {{ __('messages.work.location.requesting') }}
                        </p>

                        <div class="mt-3 hidden text-sm text-slate-700" data-location-details>
                            <p data-location-coordinates></p>
                            <p class="mt-1 text-xs text-slate-500" data-location-accuracy></p>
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

                        <button type="button" data-location-retry
                                class="mt-3 hidden rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            {{ __('messages.work.actions.retry_location') }}
                        </button>

                        <button type="button" data-location-manual-toggle
                                @class([
                                    'mt-3 block text-sm font-semibold text-indigo-600 hover:text-indigo-500',
                                    'hidden' => old('location_mode') === 'manual',
                                ])>
                            {{ __('messages.work.actions.manual_location') }}
                        </button>

                        <div @class([
                            'mt-4 space-y-4 rounded-lg border border-slate-200 bg-white p-4',
                            'hidden' => old('location_mode') !== 'manual',
                        ]) data-location-manual>
                            <p class="text-xs leading-relaxed text-slate-500">{{ __('messages.work.location.manual_help') }}</p>

                            <div>
                                <label for="manual_street" class="block text-sm font-medium text-slate-700">
                                    {{ __('messages.work.fields.manual_street') }}
                                </label>
                                <input id="manual_street" name="manual_street" type="text"
                                       value="{{ old('manual_street') }}"
                                       maxlength="255" autocomplete="street-address"
                                       placeholder="{{ __('messages.work.fields.manual_street_placeholder') }}"
                                       data-manual-street
                                       @if (old('location_mode') === 'manual') required @endif
                                       class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('manual_street') border-rose-400 @enderror">
                                @error('manual_street')
                                    <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="manual_house_number" class="block text-sm font-medium text-slate-700">
                                    {{ __('messages.work.fields.manual_house_number') }}
                                </label>
                                <input id="manual_house_number" name="manual_house_number" type="text"
                                       value="{{ old('manual_house_number') }}"
                                       maxlength="32" autocomplete="off"
                                       placeholder="{{ __('messages.work.fields.manual_house_number_placeholder') }}"
                                       data-manual-house-number
                                       @if (old('location_mode') === 'manual') required @endif
                                       class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('manual_house_number') border-rose-400 @enderror">
                                @error('manual_house_number')
                                    <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="button" data-location-manual-cancel
                                    class="text-sm font-semibold text-slate-600 hover:text-slate-800">
                                {{ __('messages.work.actions.try_automatic_location') }}
                            </button>
                        </div>

                        <div class="mt-4 hidden space-y-4 rounded-lg border border-slate-200 bg-white p-4" data-location-adjust>
                            <p class="text-xs leading-relaxed text-slate-500">{{ __('messages.work.location.adjust_help') }}</p>

                            <div>
                                <label for="street_offset" class="block text-sm font-medium text-slate-700">
                                    {{ __('messages.work.location.street_offset') }}
                                </label>
                                <select id="street_offset" name="street_offset" data-street-offset
                                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                    @foreach ([-2, -1, 0, 1, 2] as $streetOffset)
                                        <option value="{{ $streetOffset }}" @selected((int) old('street_offset', 0) === $streetOffset)>
                                            {{ match ($streetOffset) {
                                                -2 => __('messages.work.location.street_minus_2'),
                                                -1 => __('messages.work.location.street_minus_1'),
                                                0 => __('messages.work.location.street_zero'),
                                                1 => __('messages.work.location.street_plus_1'),
                                                2 => __('messages.work.location.street_plus_2'),
                                            } }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="number_offset" class="block text-sm font-medium text-slate-700">
                                    {{ __('messages.work.location.number_offset') }}
                                </label>
                                <select id="number_offset" name="number_offset" data-number-offset
                                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                    @foreach (range(-10, 10) as $numberOffset)
                                        <option value="{{ $numberOffset }}" @selected((int) old('number_offset', 0) === $numberOffset)>
                                            {{ $numberOffset === 0 ? __('messages.work.location.number_zero') : __('messages.work.location.number_value', ['count' => $numberOffset]) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <p class="text-sm font-medium text-slate-700" data-adjusted-preview></p>

                            <button type="button" data-location-confirm
                                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                                {{ __('messages.work.location.confirm_adjusted') }}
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
                    @error('location_confirmed')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" data-submit-arrival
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
                        'found' => __('messages.work.location.found'),
                        'unavailable' => __('messages.work.location.unavailable'),
                        'coordinates' => __('messages.work.location.coordinates', ['coordinates' => '__COORDS__']),
                        'accuracy' => __('messages.work.location.accuracy', ['meters' => '__METERS__']),
                        'adjustedPreview' => __('messages.work.location.adjusted_preview', ['coordinates' => '__COORDS__']),
                        'confirmed' => __('messages.work.location.confirmed', ['coordinates' => '__COORDS__']),
                        'confirmedAdjusted' => __('messages.work.location.confirmed_adjusted', ['coordinates' => '__COORDS__']),
                        'locationRequired' => __('messages.work.errors.location_required'),
                    ];
                @endphp
                <script type="application/json" id="work-arrival-translations">{!! json_encode($workArrivalTranslations, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8">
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
                                    {{ __('messages.work.arrived_with', ['with' => $historySession->arrived_alone ? __('messages.work.alone') : \App\Support\Transliteration::forLocale($historySession->arrived_with)]) }}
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
                            $historyManualAddress = $historySession->usesManualLocation()
                                ? trim(\App\Support\Transliteration::forLocale($historySession->manual_street).' '.$historySession->manual_house_number)
                                : null;
                            $historyAccuracy = $historySession->accuracyValue();
                            $historyNoteLines = $historySession->activityNoteLines();
                        @endphp
                        @if ($historySession->usesManualLocation())
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                                {{ __('messages.work.location.manual_summary', ['address' => $historyManualAddress]) }}
                            </p>
                        @elseif ($historyLocation !== '-')
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                                <span class="font-semibold">{{ __('messages.work.location.label') }}:</span>
                                {{ $historyLocation }}
                                @if ($historyAccuracy !== null)
                                    &middot; {{ __('messages.work.location.accuracy', ['meters' => $historyAccuracy]) }}
                                @endif
                            </p>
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
