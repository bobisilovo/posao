<?php

namespace App\Filament\Resources\Tasks\Tables;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;
use App\Support\Transliteration;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TasksTable
{
    public static function configure(Table $table): Table
    {
        $actor = auth()->user();

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.tasks.fields.title'))
                    ->searchable()
                    ->limit(60),
                TextColumn::make('assignees_list')
                    ->label(__('admin.tasks.fields.assignees'))
                    ->getStateUsing(function (Task $record): string {
                        $names = $record->assignees
                            ->map(fn (User $user): string => Transliteration::forLocale($user->full_name))
                            ->filter()
                            ->values()
                            ->all();

                        if ($names === [] && $record->assignedTo !== null) {
                            $names = [Transliteration::forLocale($record->assignedTo->full_name)];
                        }

                        return implode(', ', $names);
                    })
                    ->wrap()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(__('admin.tasks.fields.status'))
                    ->badge(),
                TextColumn::make('due_date')
                    ->label(__('admin.tasks.fields.due_date'))
                    ->date('d.m.Y')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('institution.name')
                    ->label(__('admin.tasks.fields.institution'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->placeholder('-')
                    ->toggleable()
                    ->visible(fn (): bool => $actor instanceof User && $actor->role === UserRole::SuperAdmin),
                TextColumn::make('created_at')
                    ->label(__('admin.tasks.fields.created_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.tasks.fields.status'))
                    ->options(collect(TaskStatus::cases())
                        ->mapWithKeys(fn (TaskStatus $status): array => [$status->value => $status->getLabel()])
                        ->all()),
            ])
            ->searchUsing(function (Builder $query, string $search): void {
                $variants = Transliteration::searchVariants($search);

                $query->where(function (Builder $query) use ($variants): void {
                    foreach ($variants as $variant) {
                        $query->orWhere('title', 'like', "%{$variant}%");
                        $query->orWhereHas('assignees', function (Builder $query) use ($variant): void {
                            $query->where('first_name', 'like', "%{$variant}%")
                                ->orWhere('last_name', 'like', "%{$variant}%")
                                ->orWhere('email', 'like', "%{$variant}%");
                        });
                        $query->orWhereHas('assignedTo', function (Builder $query) use ($variant): void {
                            $query->where('first_name', 'like', "%{$variant}%")
                                ->orWhere('last_name', 'like', "%{$variant}%")
                                ->orWhere('email', 'like', "%{$variant}%");
                        });
                    }
                });
            })
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
