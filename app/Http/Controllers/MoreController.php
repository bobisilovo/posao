<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class MoreController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        return view('employee.more', [
            'user' => $user,
            'unreadNotificationsCount' => $user->unreadNotifications()->count(),
            'locales' => config('app.available_locales', []),
        ]);
    }

    public function pin(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        return view('employee.pin');
    }
}
