<?php

namespace App\Filament\Resources\WorkSessions;

use App\Enums\WorkSessionStatus;
use App\Filament\Resources\WorkSessions\Actions\WorkSessionReviewActions;
use App\Filament\Resources\WorkSessions\Pages\ListWorkSessions;
use App\Filament\Resources\WorkSessions\Pages\ViewWorkSession;
use App\Filament\Resources\WorkSessions\Schemas\WorkSessionInfolist;
use App\Filament\Resources\WorkSessions\Tables\WorkSessionsTable;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\Transliteration;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WorkSessionResource extends Resource
{
    protected static ?string $model = WorkSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 0;

    public static function getModelLabel(): string
    {
        return __('admin.work_sessions.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.work_sessions.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.work_sessions.plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.group');
    }

    public static function getNavigationBadge(): ?string
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->role->isStaff()) {
            return null;
        }

        $count = WorkSession::query()
            ->visibleTo($actor)
            ->where('approval_status', WorkSessionStatus::Pending->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if ($record instanceof WorkSession) {
            $record->loadMissing('user');

            $name = $record->user?->full_name ?? static::getModelLabel();

            return Transliteration::forLocale($name);
        }

        return parent::getRecordTitle($record);
    }

    public static function getEloquentQuery(): Builder
    {
        $actor = auth()->user();

        $query = WorkSession::query()->with([
            'user',
            'institution',
            'workSite',
            'companions',
            'approvedBy',
            'rejectedBy',
            'copiedBy',
            'sourceWorkSession.user',
        ]);

        if ($actor instanceof User) {
            $query->visibleTo($actor);
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function infolist(Schema $schema): Schema
    {
        return WorkSessionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkSessionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    /**
     * @return array<int, Action>
     */
    public static function reviewActions(): array
    {
        return WorkSessionReviewActions::all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkSessions::route('/'),
            'view' => ViewWorkSession::route('/{record}'),
        ];
    }
}
