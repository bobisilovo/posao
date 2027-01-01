<?php

namespace App\Filament\Resources\Absences;

use App\Enums\AbsenceStatus;
use App\Filament\Resources\Absences\Pages\ListAbsences;
use App\Filament\Resources\Absences\Pages\ViewAbsence;
use App\Filament\Resources\Absences\Schemas\AbsenceInfolist;
use App\Filament\Resources\Absences\Tables\AbsencesTable;
use App\Models\Absence;
use App\Models\User;
use App\Support\Transliteration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AbsenceResource extends Resource
{
    protected static ?string $model = Absence::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('admin.absences.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.absences.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.absences.plural');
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

        $count = Absence::query()
            ->visibleTo($actor)
            ->where('status', AbsenceStatus::Pending->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if ($record instanceof Absence) {
            $record->loadMissing('user');

            return Transliteration::forLocale($record->user?->full_name ?? static::getModelLabel());
        }

        return parent::getRecordTitle($record);
    }

    public static function getEloquentQuery(): Builder
    {
        $actor = auth()->user();

        $query = Absence::query()->with(['user', 'institution', 'reviewedBy']);

        if ($actor instanceof User) {
            $query->visibleTo($actor);
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function infolist(Schema $schema): Schema
    {
        return AbsenceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AbsencesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAbsences::route('/'),
            'view' => ViewAbsence::route('/{record}'),
        ];
    }
}
