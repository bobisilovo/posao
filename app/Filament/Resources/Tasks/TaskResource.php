<?php

namespace App\Filament\Resources\Tasks;

use App\Filament\Resources\Tasks\Pages\CreateTask;
use App\Filament\Resources\Tasks\Pages\EditTask;
use App\Filament\Resources\Tasks\Pages\ListTasks;
use App\Filament\Resources\Tasks\Pages\ViewTask;
use App\Filament\Resources\Tasks\Schemas\TaskForm;
use App\Filament\Resources\Tasks\Schemas\TaskInfolist;
use App\Filament\Resources\Tasks\Tables\TasksTable;
use App\Models\Task;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('admin.tasks.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.tasks.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.tasks.plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.group');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if ($record instanceof Task) {
            return $record->title;
        }

        return parent::getRecordTitle($record);
    }

    public static function getEloquentQuery(): Builder
    {
        $actor = auth()->user();

        $query = Task::query()->with(['assignees', 'assignedTo', 'createdBy', 'institution']);

        if ($actor instanceof User) {
            $query->visibleTo($actor);
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return TaskForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TaskInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TasksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTasks::route('/'),
            'create' => CreateTask::route('/create'),
            'view' => ViewTask::route('/{record}'),
            'edit' => EditTask::route('/{record}/edit'),
        ];
    }
}
