<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        $period = (string) $request->query('period', 'week');

        if (! in_array($period, ['week', 'month', 'last_month'], true)) {
            $period = 'week';
        }

        $now = CarbonImmutable::now();

        [$start, $end] = match ($period) {
            'month' => [$now->startOfMonth(), $now->endOfMonth()],
            'last_month' => [$now->startOfMonth()->subMonth(), $now->startOfMonth()->subMonth()->endOfMonth()],
            default => [$now->startOfWeek(CarbonImmutable::MONDAY), $now->endOfWeek(CarbonImmutable::SUNDAY)],
        };

        $sessions = $user->workSessions()
            ->whereBetween('arrived_at', [$start, $end])
            ->orderByDesc('arrived_at')
            ->orderByDesc('id')
            ->get();

        $totalSeconds = $sessions
            ->filter(fn ($session): bool => ! $session->isRejected())
            ->sum(fn ($session): int => $session->elapsedSeconds());

        return view('employee.history', [
            'period' => $period,
            'start' => $start,
            'end' => $end,
            'sessions' => $sessions,
            'totalSeconds' => $totalSeconds,
        ]);
    }
}
