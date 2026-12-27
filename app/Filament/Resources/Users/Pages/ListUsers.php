<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('admin.users.actions.create')),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $actor = auth()->user();
        $query = User::query();

        if ($actor instanceof User) {
            $query->visibleTo($actor);
        } else {
            $query->whereRaw('1 = 0');
        }

        $allCount = (clone $query)->count();
        $activeCount = (clone $query)->active()->count();
        $inactiveCount = (clone $query)->inactive()->count();

        return [
            'all' => Tab::make(__('admin.users.tabs.all'))
                ->badge($allCount),
            'active' => Tab::make(__('admin.users.tabs.active'))
                ->badge($activeCount)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->active()),
            'inactive' => Tab::make(__('admin.users.tabs.inactive'))
                ->badge($inactiveCount)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->inactive()),
        ];
    }
}
