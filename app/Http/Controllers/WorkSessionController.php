<?php

namespace App\Http\Controllers;

use App\Enums\WorkActivityStatus;
use App\Enums\WorkSessionStatus;
use App\Http\Requests\StoreWorkSessionRequest;
use App\Models\WorkSession;
use App\Support\LocationAdjuster;
use App\Support\Transliteration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WorkSessionController extends Controller
{
    public function store(StoreWorkSessionRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->activeWorkSession() !== null) {
            return redirect()
                ->route('home')
                ->with('error', __('messages.work.errors.already_active'));
        }

        $data = $request->validated();
        $arrivedAlone = $request->boolean('arrived_alone');
        $arrivedWith = trim((string) ($data['arrived_with'] ?? ''));
        $isManualLocation = ($data['location_mode'] ?? 'gps') === 'manual';

        $detectedLatitude = null;
        $detectedLongitude = null;
        $latitude = null;
        $longitude = null;
        $locationAccuracy = null;
        $streetOffset = 0;
        $numberOffset = 0;
        $manualStreet = null;
        $manualHouseNumber = null;

        if ($isManualLocation) {
            $manualStreet = Transliteration::toLatin(trim((string) $data['manual_street']));
            $manualHouseNumber = Transliteration::toLatin(trim((string) $data['manual_house_number']));
        } else {
            $detectedLatitude = (float) $data['detected_latitude'];
            $detectedLongitude = (float) $data['detected_longitude'];
            $locationAccuracy = isset($data['location_accuracy']) ? (float) $data['location_accuracy'] : null;
            $streetOffset = (int) ($data['street_offset'] ?? 0);
            $numberOffset = (int) ($data['number_offset'] ?? 0);

            $adjusted = LocationAdjuster::adjust(
                $detectedLatitude,
                $detectedLongitude,
                $streetOffset,
                $numberOffset,
            );

            $latitude = $adjusted['latitude'];
            $longitude = $adjusted['longitude'];
        }

        WorkSession::query()->create([
            'user_id' => $user->getKey(),
            'institution_id' => $user->institution_id,
            'approval_status' => WorkSessionStatus::Pending,
            'activity_status' => WorkActivityStatus::Working,
            'arrived_at' => now(),
            'arrived_alone' => $arrivedAlone,
            'arrived_with' => $arrivedAlone || $arrivedWith === '' ? null : Transliteration::toLatin($arrivedWith),
            'detected_latitude' => $detectedLatitude,
            'detected_longitude' => $detectedLongitude,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'location_accuracy' => $locationAccuracy,
            'street_offset' => $streetOffset,
            'number_offset' => $numberOffset,
            'location_adjusted' => ! $isManualLocation && ($streetOffset !== 0 || $numberOffset !== 0),
            'manual_street' => $manualStreet,
            'manual_house_number' => $manualHouseNumber,
        ]);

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

        $attributes = [
            'activity_status' => $activity,
            'activity_changed_at' => now(),
        ];

        if ($activity === WorkActivityStatus::Finished) {
            $attributes['finished_at'] = now();
        }

        $workSession->forceFill($attributes)->save();

        return redirect()
            ->route('home')
            ->with('status', __('messages.work.flash.activity_updated'));
    }
}
