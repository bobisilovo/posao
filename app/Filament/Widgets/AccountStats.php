<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Enums\WorkSessionStatus;
use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AccountStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return [];
        }

        $visibleUsers = User::query()->visibleTo($actor);

        $stats = [
            Stat::make(__('admin.stats.users'), (clone $visibleUsers)->count())
                ->icon(Heroicon::OutlinedUsers)
                ->color('primary'),
            Stat::make(
                __('admin.stats.staff'),
                (clone $visibleUsers)
                    ->whereIn('role', [UserRole::Admin->value, UserRole::Director->value, UserRole::Employee->value])
                    ->count(),
            )
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('info'),
        ];

        $stats[] = Stat::make(
            __('admin.stats.pending_arrivals'),
            WorkSession::query()
                ->visibleTo($actor)
                ->where('approval_status', WorkSessionStatus::Pending->value)
                ->count(),
        )
            ->icon(Heroicon::OutlinedClock)
            ->color('warning');

        if ($actor->role === UserRole::SuperAdmin) {
            $stats[] = Stat::make(__('admin.stats.institutions'), Institution::query()->count())
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->color('success');
        }

        return $stats;
    }
}
