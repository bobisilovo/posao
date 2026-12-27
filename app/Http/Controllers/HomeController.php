<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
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
        $showStartForm = false;

        if ($user instanceof User && $user->role === UserRole::Employee) {
            $activeSession = $user->activeWorkSession();
            $latestSession = $activeSession ?? $user->latestWorkSession();
            $arrivalHistory = $user->workSessions()
                ->latest('arrived_at')
                ->latest('id')
                ->get();
            $showStartForm = $request->boolean('start') && $activeSession === null;
        }

        return view('home', [
            'activeSession' => $activeSession,
            'latestSession' => $latestSession,
            'arrivalHistory' => $arrivalHistory,
            'showStartForm' => $showStartForm,
        ]);
    }
}
