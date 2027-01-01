<?php

namespace App\Filament\Resources\WorkSessions\Tables;

use App\Enums\UserRole;
use App\Enums\WorkActivityStatus;
use App\Enums\WorkSessionStatus;
use App\Filament\Resources\WorkSessions\Actions\WorkSessionHoursActions;
use App\Filament\Resources\WorkSessions\Actions\WorkSessionReviewActions;
use App\Filament\Resources\WorkSessions\Pages\ListWorkSessions;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\GeoDistance;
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
                TextColumn::make('work_site_name')
                    ->label(__('admin.work_sessions.fields.work_site'))
                    ->getStateUsing(fn (WorkSession $record): ?string => $record->workSiteNameLabel())
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('arrived_with')
                    ->label(__('admin.work_sessions.fields.arrived_with'))
                    ->getStateUsing(fn (WorkSession $record): ?string => $record->arrived_alone
                        ? __('admin.work_sessions.alone')
                        : ($record->arrivedWithSummary() === null
                            ? null
                            : Transliteration::forLocale($record->arrivedWithSummary())))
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
                TextColumn::make('recognized_time')
                    ->label(__('admin.work_sessions.fields.recognized_hours'))
                    ->getStateUsing(fn (WorkSession $record): string => number_format($record->recognizedHours(), 2).' h')
                    ->description(fn (WorkSession $record): string => __('admin.work_sessions.fields.time_break_errand', [
                        'break' => gmdate('H:i', $record->breakSeconds()),
                        'errand' => gmdate('H:i', $record->errandSeconds()),
                    ]))
                    ->color(fn (WorkSession $record): ?string => $record->isOvertime()
                        ? 'danger'
                        : ($record->hasManualHours() ? 'warning' : null))
                    ->placeholder('-'),
                TextColumn::make('location_summary')
                    ->label(__('admin.work_sessions.fields.location'))
                    ->getStateUsing(fn (WorkSession $record): string => $record->locationSummary())
                    ->placeholder('-'),
                TextColumn::make('detected_address')
                    ->label(__('admin.work_sessions.fields.detected_address'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('distance_meters')
                    ->label(__('admin.work_sessions.fields.distance_meters'))
                    ->getStateUsing(fn (WorkSession $record): ?string => $record->distance_meters === null
                        ? null
                        : GeoDistance::format((float) $record->distance_meters))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('location_accuracy')
                    ->label(__('admin.work_sessions.fields.location_accuracy'))
                    ->getStateUsing(fn (WorkSession $record): ?string => $record->accuracyLabel())
                    ->placeholder('-')
                    ->toggleable(),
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
                        $query->orWhere('detected_address', 'like', "%{$variant}%");
                        $query->orWhere('selected_address', 'like', "%{$variant}%");
                        $query->orWhereHas('user', function (Builder $query) use ($variant): void {
                            $query->orWhere('first_name', 'like', "%{$variant}%")
                                ->orWhere('last_name', 'like', "%{$variant}%")
                                ->orWhere('email', 'like', "%{$variant}%");
                        });
                        $query->orWhere('work_site_name', 'like', "%{$variant}%");
                        $query->orWhereHas('institution', function (Builder $query) use ($variant): void {
                            $query->orWhere('name', 'like', "%{$variant}%");
                        });
                        $query->orWhereHas('companions', function (Builder $query) use ($variant): void {
                            $query->where('first_name', 'like', "%{$variant}%")
                                ->orWhere('last_name', 'like', "%{$variant}%");
                        });
                    }
                });
            })
            ->recordActions([
                ViewAction::make(),
                ...WorkSessionReviewActions::all(),
                ...WorkSessionHoursActions::all(),
            ])
            ->toolbarActions([]);
    }
}
