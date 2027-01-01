<?php

namespace App\Http\Controllers;

use App\Enums\WorkActivityStatus;
use App\Enums\WorkSessionStatus;
use App\Http\Requests\StoreWorkSessionRequest;
use App\Models\User;
use App\Models\WorkSession;
use App\Services\WorkArrivalLocationService;
use App\Support\Transliteration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkSessionController extends Controller
{
    public function __construct(private WorkArrivalLocationService $locationService) {}

    public function store(StoreWorkSessionRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->activeWorkSession() !== null) {
            return redirect()
                ->route('home')
                ->with('error', __('messages.work.errors.already_active'));
        }

        $institution = $user->institution;

        if ($institution === null) {
            throw ValidationException::withMessages([
                'location' => __('messages.work.location.institution_not_configured'),
            ]);
        }

        $data = $request->validated();
        $locale = $user->preferredLocale();
        $accuracy = isset($data['location_accuracy']) ? (float) $data['location_accuracy'] : null;
        $detectedLatitude = (float) $data['detected_latitude'];
        $detectedLongitude = (float) $data['detected_longitude'];

        $assessment = $this->locationService->assess(
            $institution,
            $detectedLatitude,
            $detectedLongitude,
            $accuracy,
            $locale,
        );

        $withinRadius = $assessment['configured'] && $assessment['within_radius'];
        $detectedAddress = $assessment['detected_address'];
        $selectedInput = trim((string) ($data['selected_address'] ?? ''));

        if (! $withinRadius && $selectedInput === '') {
            throw ValidationException::withMessages([
                'location' => $assessment['message'] ?? __('messages.work.location.address_required'),
            ]);
        }

        $workSiteId = $withinRadius ? $assessment['work_site_id'] : null;
        $workSiteName = $withinRadius ? $assessment['work_site_name'] : null;
        $selectedAddress = $detectedAddress;
        $selectedLatitude = $detectedLatitude;
        $selectedLongitude = $detectedLongitude;
        $selectedDistance = $assessment['distance_meters'];
        $verificationRadius = $withinRadius ? $assessment['radius_meters'] : null;
        $adjusted = false;

        $isDifferentAddress = $selectedInput !== ''
            && ($detectedAddress === null || mb_strtolower($selectedInput) !== mb_strtolower(trim($detectedAddress)));

        if ($isDifferentAddress) {
            $verification = $this->locationService->verifyAddress($institution, $selectedInput, $accuracy, $locale);

            if ($verification['verified']) {
                if (! $verification['within_radius'] && $withinRadius) {
                    throw ValidationException::withMessages([
                        'selected_address' => $verification['message'] ?? __('messages.work.location.address_outside_radius'),
                    ]);
                }

                $selectedAddress = $verification['address'];
                $selectedLatitude = $verification['latitude'];
                $selectedLongitude = $verification['longitude'];
                $selectedDistance = $verification['distance_meters'];
                $adjusted = true;

                if ($verification['within_radius']) {
                    $workSiteId = $verification['work_site_id'] ?? $workSiteId;
                    $workSiteName = $verification['work_site_name'] ?? $workSiteName;
                    $verificationRadius = $verification['radius_meters'] ?? null;
                } else {
                    $workSiteId = null;
                    $workSiteName = null;
                    $verificationRadius = null;
                }
            } elseif (in_array($verification['reason'], ['not_configured', 'geocode_unavailable'], true)) {
                $selectedAddress = $selectedInput;
                $selectedLatitude = null;
                $selectedLongitude = null;
                $selectedDistance = null;
                $adjusted = true;
            } else {
                throw ValidationException::withMessages([
                    'selected_address' => $verification['message'] ?? __('messages.work.location.address_not_found'),
                ]);
            }
        } elseif ($selectedInput !== '' && ! $withinRadius) {
            $selectedAddress = $selectedInput;
            $workSiteId = null;
            $workSiteName = null;
        }

        $arrivedAlone = $request->boolean('arrived_alone');
        $arrivedWith = trim((string) ($data['arrived_with'] ?? ''));
        $companionIds = $arrivedAlone ? [] : $request->companionIds();
        $companions = collect();

        if ($companionIds !== []) {
            $companions = User::query()
                ->whereIn('id', $companionIds)
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get();

            $names = $companions
                ->map(fn (User $companion): string => $companion->full_name)
                ->filter()
                ->implode(', ');

            if ($names !== '') {
                $arrivedWith = $names;
                $arrivedAlone = false;
            }
        }

        $session = WorkSession::query()->create([
            'user_id' => $user->getKey(),
            'institution_id' => $user->institution_id,
            'work_site_id' => $workSiteId,
            'work_site_name' => $workSiteName,
            'approval_status' => WorkSessionStatus::Pending,
            'activity_status' => WorkActivityStatus::Working,
            'arrived_at' => now(),
            'arrived_alone' => $arrivedAlone || $arrivedWith === '',
            'arrived_with' => $arrivedAlone || $arrivedWith === '' ? null : Transliteration::toLatin($arrivedWith),
            'detected_latitude' => $detectedLatitude,
            'detected_longitude' => $detectedLongitude,
            'detected_address' => $detectedAddress,
            'latitude' => $selectedLatitude ?? $detectedLatitude,
            'longitude' => $selectedLongitude ?? $detectedLongitude,
            'location_accuracy' => $accuracy,
            'street_offset' => 0,
            'number_offset' => 0,
            'location_adjusted' => $adjusted,
            'manual_street' => null,
            'manual_house_number' => null,
            'selected_address' => $selectedAddress,
            'selected_latitude' => $selectedLatitude,
            'selected_longitude' => $selectedLongitude,
            'distance_meters' => $assessment['distance_meters'],
            'selected_distance_meters' => $selectedDistance,
            'workplace_radius_meters' => $verificationRadius,
        ]);

        if ($companions->isNotEmpty()) {
            $session->companions()->sync($companions->modelKeys());
        }

        return redirect()
            ->route('home')
            ->with('status', __('messages.work.flash.arrived'));
    }

    public function updateActivity(Request $request, WorkSession $workSession): RedirectResponse
    {
        Gate::authorize('update', $workSession);

        $validated = $request->validate([
            'activity' => ['required', Rule::enum(WorkActivityStatus::class)],
        ]);

        $activity = WorkActivityStatus::from($validated['activity']);

        if ($workSession->isRejected() || $workSession->isFinished()) {
            return redirect()
                ->route('home')
                ->with('error', __('messages.work.errors.session_closed'));
        }

        $workSession->transitionActivity($activity);

        return redirect()
            ->route('home')
            ->with('status', __('messages.work.flash.activity_updated'));
    }
}
