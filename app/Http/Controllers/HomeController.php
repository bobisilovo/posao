<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\GoogleMapsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $activeSession = null;
        $latestSession = null;
        $arrivalHistory = collect();
        $todaySessions = collect();
        $todaySeconds = 0;
        $showStartForm = false;
        $institution = null;
        $googleBrowserKey = null;

        if ($user instanceof User && $user->isEmployee()) {
            $activeSession = $user->activeWorkSession();
            $latestSession = $activeSession ?? $user->latestWorkSession();
            $arrivalHistory = $user->workSessions()
                ->latest('arrived_at')
                ->latest('id')
                ->get();
            $todaySessions = $user->workSessions()
                ->whereDate('arrived_at', now()->toDateString())
                ->orderBy('arrived_at')
                ->get();
            $todaySeconds = $user->todayElapsedSeconds();
            $showStartForm = $request->boolean('start') && $activeSession === null;
            $institution = $user->institution;
            $googleBrowserKey = app(GoogleMapsService::class)->browserKey();
        }

        return view('home', [
            'activeSession' => $activeSession,
            'latestSession' => $latestSession,
            'arrivalHistory' => $arrivalHistory,
            'todaySessions' => $todaySessions,
            'todaySeconds' => $todaySeconds,
            'showStartForm' => $showStartForm,
            'institution' => $institution,
            'googleBrowserKey' => $googleBrowserKey,
        ]);
    }
}
