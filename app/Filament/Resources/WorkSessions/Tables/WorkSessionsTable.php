<?php

namespace App\Filament\Resources\WorkSessions\Tables;

use App\Enums\UserRole;
use App\Enums\WorkActivityStatus;
use App\Enums\WorkSessionStatus;
use App\Filament\Resources\WorkSessions\Actions\WorkSessionReviewActions;
use App\Filament\Resources\WorkSessions\Pages\ListWorkSessions;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\Transliteration;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WorkSessionsTable
{
    public static function configure(Table $table): Table
    {
        $actor = auth()->user();

        return $table
            ->modifyQueryUsing(function (Builder $query, ListWorkSessions $livewire): Builder {
                $status = WorkSessionStatus::tryFrom((string) $livewire->status);

                if ($status !== null) {
                    $query->where('approval_status', $status->value);
                }

                return $query;
            })
            ->defaultSort('arrived_at', 'desc')
            ->columns([
                TextColumn::make('employee')
                    ->label(__('admin.work_sessions.fields.employee'))
                    ->getStateUsing(fn (WorkSession $record): string => Transliteration::forLocale($record->user->full_name))
                    ->searchable(),
                TextColumn::make('institution.name')
                    ->label(__('admin.work_sessions.fields.institution'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable()
                    ->visible(fn (): bool => $actor instanceof User && $actor->role === UserRole::SuperAdmin),
                TextColumn::make('arrived_at')
                    ->label(__('admin.work_sessions.fields.arrived_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('arrived_with')
                    ->label(__('admin.work_sessions.fields.arrived_with'))
                    ->getStateUsing(fn (WorkSession $record): string => $record->arrived_alone
                        ? __('admin.work_sessions.alone')
                        : Transliteration::forLocale($record->arrived_with))
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('approval_status')
                    ->label(__('admin.work_sessions.fields.approval_status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('activity_status')
                    ->label(__('admin.work_sessions.fields.activity_status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('location_summary')
                    ->label(__('admin.work_sessions.fields.location'))
                    ->getStateUsing(fn (WorkSession $record): string => $record->usesManualLocation()
                        ? Transliteration::forLocale(trim(($record->manual_street ?? '').' '.($record->manual_house_number ?? '')))
                        : ($record->latitude !== null && $record->longitude !== null
                            ? number_format((float) $record->latitude, 7).', '.number_format((float) $record->longitude, 7)
                            : '-'))
                    ->placeholder('-'),
                TextColumn::make('finished_at')
                    ->label(__('admin.work_sessions.fields.finished_at'))
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('activity_status')
                    ->label(__('admin.work_sessions.filters.activity_status'))
                    ->options(collect(WorkActivityStatus::cases())
                        ->mapWithKeys(fn (WorkActivityStatus $status): array => [$status->value => $status->getLabel()])
                        ->all()),
                SelectFilter::make('institution_id')
                    ->label(__('admin.work_sessions.filters.institution'))
                    ->relationship('institution', 'name')
                    ->visible(fn (): bool => $actor instanceof User && $actor->role === UserRole::SuperAdmin),
            ])
            ->searchUsing(function (Builder $query, string $search): void {
                $variants = Transliteration::searchVariants($search);

                $query->where(function (Builder $query) use ($variants): void {
                    foreach ($variants as $variant) {
                        $query->orWhere('arrived_with', 'like', "%{$variant}%");
                        $query->orWhere('manual_street', 'like', "%{$variant}%");
                        $query->orWhere('manual_house_number', 'like', "%{$variant}%");
                        $query->orWhereHas('user', function (Builder $query) use ($variant): void {
                            $query->orWhere('first_name', 'like', "%{$variant}%")
                                ->orWhere('last_name', 'like', "%{$variant}%")
                                ->orWhere('email', 'like', "%{$variant}%");
                        });
                        $query->orWhereHas('institution', function (Builder $query) use ($variant): void {
                            $query->orWhere('name', 'like', "%{$variant}%");
                        });
                    }
                });
            })
            ->recordActions([
                ViewAction::make(),
                ...WorkSessionReviewActions::all(),
            ])
            ->toolbarActions([]);
    }
}
