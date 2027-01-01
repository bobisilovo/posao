<?php

namespace App\Filament\Resources\WorkSites;

use App\Filament\Resources\WorkSites\Pages\CreateWorkSite;
use App\Filament\Resources\WorkSites\Pages\EditWorkSite;
use App\Filament\Resources\WorkSites\Pages\ListWorkSites;
use App\Filament\Resources\WorkSites\Pages\ViewWorkSite;
use App\Filament\Resources\WorkSites\Schemas\WorkSiteForm;
use App\Filament\Resources\WorkSites\Schemas\WorkSiteInfolist;
use App\Filament\Resources\WorkSites\Tables\WorkSitesTable;
use App\Models\User;
use App\Models\WorkSite;
use App\Support\Transliteration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WorkSiteResource extends Resource
{
    protected static ?string $model = WorkSite::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('admin.work_sites.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.work_sites.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.work_sites.plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.group');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if ($record instanceof WorkSite) {
            return Transliteration::forLocale($record->name);
        }

        return parent::getRecordTitle($record);
    }

    public static function getEloquentQuery(): Builder
    {
        $actor = auth()->user();

        $query = WorkSite::query()
            ->with('institution')
            ->withCount('workSessions');

        if ($actor instanceof User) {
            $query->visibleTo($actor);
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return WorkSiteForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return WorkSiteInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkSitesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkSites::route('/'),
            'create' => CreateWorkSite::route('/create'),
            'view' => ViewWorkSite::route('/{record}'),
            'edit' => EditWorkSite::route('/{record}/edit'),
        ];
    }
}
