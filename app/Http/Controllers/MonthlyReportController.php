<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class MonthlyReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isEmployee(), 403);

        $month = $this->normalizeMonth($request->query('month'));
        $monthStart = CarbonImmutable::createFromFormat('!Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->endOfMonth();

        $sessions = $user->workSessions()
            ->whereBetween('arrived_at', [$monthStart, $monthEnd])
            ->orderBy('arrived_at')
            ->get();

        $sessionsByDay = $sessions->groupBy(fn ($session): int => $session->arrived_at->day);
        $totalSeconds = $sessions
            ->filter(fn ($session): bool => ! $session->isRejected())
            ->sum(fn ($session): int => $session->recognizedSeconds());

        $breakSeconds = $sessions
            ->filter(fn ($session): bool => ! $session->isRejected())
            ->sum(fn ($session): int => $session->breakSeconds());

        $errandSeconds = $sessions
            ->filter(fn ($session): bool => ! $session->isRejected())
            ->sum(fn ($session): int => $session->errandSeconds());

        return view('employee.report', [
            'month' => $month,
            'monthStart' => $monthStart,
            'monthEnd' => $monthEnd,
            'sessionsByDay' => $sessionsByDay,
            'totalSeconds' => $totalSeconds,
            'breakSeconds' => $breakSeconds,
            'errandSeconds' => $errandSeconds,
            'previousMonth' => $monthStart->subMonth()->format('Y-m'),
            'nextMonth' => $monthStart->addMonth()->format('Y-m'),
            'workDays' => $sessionsByDay->count(),
        ]);
    }

    private function normalizeMonth(mixed $month): string
    {
        if (is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1) {
            return $month;
        }

        return now()->format('Y-m');
    }
}
