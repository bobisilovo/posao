<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        $unreadIds = $user->unreadNotifications()->pluck('id')->all();
        $notifications = $user->notifications()
            ->latest()
            ->limit(50)
            ->get();

        if ($unreadIds !== []) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        return view('employee.notifications', [
            'notifications' => $notifications,
            'unreadIds' => $unreadIds,
        ]);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        $user->unreadNotifications()->update(['read_at' => now()]);

        return redirect()
            ->route('notifications.index')
            ->with('status', __('messages.notifications.all_read'));
    }
}
