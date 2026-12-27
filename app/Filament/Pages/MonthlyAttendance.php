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
     *     rows: list<array{rb: int, first_name: string, last_name: string, days: array<int, string>}>
     * }
     */
    public function getAttendanceMatrix(): array
    {
        $monthStart = $this->monthStart();
        $monthEnd = $monthStart->endOfMonth();
        $days = range(1, $monthStart->daysInMonth);
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->role->isStaff()) {
            return [
                'month' => $this->month,
                'month_label' => $monthStart->format('m/Y'),
                'days' => $days,
                'rows' => [],
            ];
        }

        $employees = User::query()
            ->where('role', UserRole::Employee->value)
            ->visibleTo($actor)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        if ($employees->isEmpty()) {
            return [
                'month' => $this->month,
                'month_label' => $monthStart->format('m/Y'),
                'days' => $days,
                'rows' => [],
            ];
        }

        $workedByUser = [];

        WorkSession::query()
            ->whereIn('user_id', $employees->pluck('id'))
            ->where('approval_status', WorkSessionStatus::Approved->value)
            ->whereBetween('arrived_at', [$monthStart, $monthEnd])
            ->get(['user_id', 'arrived_at'])
            ->each(function (WorkSession $session) use (&$workedByUser): void {
                if ($session->arrived_at === null) {
                    return;
                }

                $workedByUser[$session->user_id][$session->arrived_at->day] = true;
            });

        $rows = [];

        foreach ($employees as $index => $employee) {
            $cells = [];

            foreach ($days as $day) {
                $cells[$day] = isset($workedByUser[$employee->getKey()][$day])
                    ? __('admin.attendance.worked')
                    : __('admin.attendance.not_worked');
            }

            $rows[] = [
                'rb' => $index + 1,
                'first_name' => Transliteration::forLocale($employee->first_name),
                'last_name' => Transliteration::forLocale($employee->last_name),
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
