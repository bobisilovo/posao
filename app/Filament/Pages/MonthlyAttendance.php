<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Enums\WorkSessionStatus;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\Transliteration;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

class MonthlyAttendance extends Page
{
    protected string $view = 'filament.pages.monthly-attendance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 5;

    #[Url(as: 'month')]
    public string $month = '';

    public function mount(): void
    {
        $this->month = self::normalizeMonth($this->month);
    }

    public function updatedMonth(): void
    {
        $this->month = self::normalizeMonth($this->month);
    }

    public function previousMonth(): void
    {
        $this->month = $this->monthStart()->subMonth()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = $this->monthStart()->addMonth()->format('Y-m');
    }

    public function currentMonth(): void
    {
        $this->month = now()->format('Y-m');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.attendance.navigation');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.group');
    }

    public function getTitle(): string
    {
        return __('admin.attendance.title');
    }

    public static function canAccess(): bool
    {
        $actor = auth()->user();

        return $actor instanceof User && $actor->role->isStaff();
    }

    /**
     * @return array{
     *     month: string,
     *     month_label: string,
     *     days: list<int>,
     *     rows: list<array{
     *         rb: int,
     *         first_name: string,
     *         last_name: string,
     *         total_label: string,
     *         days: array<int, array{worked: bool, hours: float, label: string, overtime: bool}>
     *     }>
     * }
     */
    public function getAttendanceMatrix(): array
    {
        $monthStart = $this->monthStart();
        $monthEnd = $monthStart->endOfMonth();
        $days = range(1, $monthStart->daysInMonth);
        $actor = auth()->user();

        $emptyMatrix = [
            'month' => $this->month,
            'month_label' => $monthStart->format('m/Y'),
            'days' => $days,
            'rows' => [],
        ];

        if (! $actor instanceof User || ! $actor->role->isStaff()) {
            return $emptyMatrix;
        }

        $employees = User::query()
            ->with('institution')
            ->where('role', UserRole::Employee->value)
            ->visibleTo($actor)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        if ($employees->isEmpty()) {
            return $emptyMatrix;
        }

        $sessionsByUserDay = [];

        WorkSession::query()
            ->whereIn('user_id', $employees->pluck('id'))
            ->where('approval_status', WorkSessionStatus::Approved->value)
            ->whereBetween('arrived_at', [$monthStart, $monthEnd])
            ->get()
            ->each(function (WorkSession $session) use (&$sessionsByUserDay): void {
                if ($session->arrived_at === null) {
                    return;
                }

                $sessionsByUserDay[$session->user_id][$session->arrived_at->day][] = $session;
            });

        $rows = [];

        foreach ($employees as $index => $employee) {
            $cells = [];
            $monthSeconds = 0;
            $dailyLimit = $employee->institution?->max_daily_hours !== null
                ? (float) $employee->institution->max_daily_hours
                : null;

            foreach ($days as $day) {
                /** @var list<WorkSession> $daySessions */
                $daySessions = $sessionsByUserDay[$employee->getKey()][$day] ?? [];

                if ($daySessions === []) {
                    $cells[$day] = [
                        'worked' => false,
                        'hours' => 0.0,
                        'label' => '0',
                        'overtime' => false,
                    ];

                    continue;
                }

                $seconds = array_sum(array_map(
                    static fn (WorkSession $session): int => $session->recognizedSeconds(),
                    $daySessions,
                ));
                $hours = round($seconds / 3600, 2);
                $monthSeconds += $seconds;

                $cells[$day] = [
                    'worked' => true,
                    'hours' => $hours,
                    'label' => self::formatHours($hours),
                    'overtime' => $dailyLimit !== null && $hours > $dailyLimit,
                ];
            }

            $rows[] = [
                'rb' => $index + 1,
                'first_name' => Transliteration::forLocale($employee->first_name),
                'last_name' => Transliteration::forLocale($employee->last_name),
                'total_label' => self::formatHours(round($monthSeconds / 3600, 2)),
                'days' => $cells,
            ];
        }

        return [
            'month' => $this->month,
            'month_label' => $monthStart->format('m/Y'),
            'days' => $days,
            'rows' => $rows,
        ];
    }

    public static function formatHours(float $hours): string
    {
        $formatted = number_format($hours, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.') ?: '0';
    }

    private function monthStart(): CarbonImmutable
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $this->month);

        return $start instanceof CarbonImmutable
            ? $start
            : CarbonImmutable::now()->startOfMonth();
    }

    private static function normalizeMonth(?string $month): string
    {
        if (is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1) {
            return $month;
        }

        return now()->format('Y-m');
    }
}
