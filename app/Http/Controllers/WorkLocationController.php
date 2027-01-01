<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WorkArrivalLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkLocationController extends Controller
{
    public function __construct(private WorkArrivalLocationService $locationService) {}

    public function check(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $institution = $user->institution;

        if ($institution === null) {
            return response()->json([
                'configured' => false,
                'within_radius' => false,
                'manual_allowed' => true,
                'message' => __('messages.work.location.institution_not_configured'),
            ], 422);
        }

        $result = $this->locationService->assess(
            $institution,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            isset($validated['accuracy']) ? (float) $validated['accuracy'] : null,
            $user->preferredLocale(),
        );

        return response()->json($result, $result['configured'] ? 200 : 422);
    }

    public function checkAddress(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        $validated = $request->validate([
            'address' => ['required', 'string', 'max:255'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $institution = $user->institution;

        if ($institution === null) {
            return response()->json([
                'verified' => false,
                'reason' => 'institution_not_configured',
                'within_radius' => false,
                'manual_allowed' => true,
                'message' => __('messages.work.location.institution_not_configured'),
            ], 422);
        }

        $result = $this->locationService->verifyAddress(
            $institution,
            (string) $validated['address'],
            isset($validated['accuracy']) ? (float) $validated['accuracy'] : null,
            $user->preferredLocale(),
        );

        return response()->json($result);
    }
}
