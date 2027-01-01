<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use App\Support\Transliteration;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.tasks.sections.details'))
                    ->schema([
                        Select::make('institution_filter')
                            ->label(__('admin.tasks.fields.institution'))
                            ->options(fn (): array => self::institutionOptions())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->dehydrated(false)
                            ->visible(fn (): bool => self::actor()?->role === UserRole::SuperAdmin)
                            ->afterStateUpdated(function (Set $set): void {
                                $set('assignee_ids', []);
                            }),
                        Select::make('assignee_ids')
                            ->label(__('admin.tasks.fields.assignees'))
                            ->options(fn (Get $get): array => self::employeeOptions(self::filterInstitutionId($get)))
                            ->searchable()
                            ->preload()
                            ->multiple()
                            ->required()
                            ->rules([
                                fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    self::validateAssignees($value, self::filterInstitutionId($get), $fail);
                                },
                            ])
                            ->hintAction(
                                Action::make('selectAllAssignees')
                                    ->label(__('admin.tasks.actions.select_all'))
                                    ->icon(Heroicon::OutlinedUsers)
                                    ->action(function (Get $get, Set $set): void {
                                        $set('assignee_ids', array_keys(self::employeeOptions(self::filterInstitutionId($get))));
                                    }),
                            )
                            ->columnSpanFull(),
                        TextInput::make('title')
                            ->label(__('admin.tasks.fields.title'))
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label(__('admin.tasks.fields.description'))
                            ->rows(4)
                            ->maxLength(5000)
                            ->columnSpanFull(),
                        DatePicker::make('due_date')
                            ->label(__('admin.tasks.fields.due_date')),
                        Select::make('status')
                            ->label(__('admin.tasks.fields.status'))
                            ->options(collect(TaskStatus::cases())
                                ->mapWithKeys(fn (TaskStatus $status): array => [$status->value => $status->getLabel()])
                                ->all())
                            ->default(TaskStatus::Open->value)
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function actor(): ?User
    {
        $actor = auth()->user();

        return $actor instanceof User ? $actor : null;
    }

    public static function filterInstitutionId(Get $get): ?int
    {
        $actor = self::actor();

        if ($actor === null) {
            return null;
        }

        if ($actor->role !== UserRole::SuperAdmin) {
            return $actor->institution_id;
        }

        $filter = $get('institution_filter');

        return is_numeric($filter) ? (int) $filter : null;
    }

    /**
     * @return array<int, string>
     */
    public static function institutionOptions(): array
    {
        return Institution::query()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Institution $institution): array => [
                $institution->getKey() => Transliteration::forLocale($institution->name),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function employeeOptions(?int $institutionId = null): array
    {
        $actor = self::actor();

        if ($actor === null) {
            return [];
        }

        return User::query()
            ->where('role', UserRole::Employee->value)
            ->where('is_active', true)
            ->when(
                $actor->role !== UserRole::SuperAdmin,
                fn ($query) => $query->where('institution_id', $actor->institution_id),
            )
            ->when(
                $actor->role === UserRole::SuperAdmin && $institutionId !== null,
                fn ($query) => $query->where('institution_id', $institutionId),
            )
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->mapWithKeys(fn (User $employee): array => [
                $employee->getKey() => Transliteration::forLocale($employee->full_name).' ('.$employee->email.')',
            ])
            ->all();
    }

    /**
     * Validate the multi-select payload against institution and role rules.
     */
    public static function validateAssignees(mixed $value, ?int $filterInstitutionId, Closure $fail): void
    {
        $actor = self::actor();

        if (! $actor instanceof User) {
            $fail(__('admin.tasks.errors.invalid_assignees'));

            return;
        }

        $ids = collect(is_array($value) ? $value : [])
            ->filter(fn (mixed $id): bool => is_numeric($id))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            $fail(__('admin.tasks.errors.assignees_required'));

            return;
        }

        $employees = User::query()
            ->whereIn('id', $ids->all())
            ->where('role', UserRole::Employee->value)
            ->where('is_active', true)
            ->get();

        if ($employees->count() !== $ids->count()) {
            $fail(__('admin.tasks.errors.invalid_assignees'));

            return;
        }

        if ($actor->role !== UserRole::SuperAdmin) {
            $valid = $employees->every(fn (User $employee): bool => $employee->institution_id === $actor->institution_id);

            if (! $valid) {
                $fail(__('admin.tasks.errors.invalid_assignees'));
            }

            return;
        }

        $institutionIds = $employees->pluck('institution_id')->filter()->unique()->values();

        if ($institutionIds->count() !== 1) {
            $fail(__('admin.tasks.errors.assignees_one_company'));

            return;
        }

        if ($filterInstitutionId !== null && $institutionIds->first() !== $filterInstitutionId) {
            $fail(__('admin.tasks.errors.invalid_assignees'));
        }
    }

    /**
     * Resolve validated assignee ids to employee models.
     *
     * @param  array<int, mixed>  $ids
     * @return Collection<int, User>
     */
    public static function resolveAssignableEmployees(array $ids): Collection
    {
        $normalized = collect($ids)
            ->filter(fn (mixed $id): bool => is_numeric($id))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        return User::query()
            ->whereIn('id', $normalized->all())
            ->where('role', UserRole::Employee->value)
            ->where('is_active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }
}
