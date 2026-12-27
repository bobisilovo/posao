<?php

namespace App\Filament\Resources\Activities\Tables;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\User;
use App\Support\Transliteration;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        $actor = auth()->user();

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('admin.activities.fields.created_at'))
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable(),
                TextColumn::make('actor_name')
                    ->label(__('admin.activities.fields.actor'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('event')
                    ->label(__('admin.activities.fields.event'))
                    ->badge()
                    ->formatStateUsing(fn (string $state, Activity $record): string => $record->getEventLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'created', 'approved' => 'success',
                        'deleted', 'rejected' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('subject_label')
                    ->label(__('admin.activities.fields.subject'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('institution.name')
                    ->label(__('admin.activities.fields.institution'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->placeholder('-')
                    ->toggleable()
                    ->visible(fn (): bool => $actor instanceof User && $actor->role === UserRole::SuperAdmin),
                TextColumn::make('changes_summary')
                    ->label(__('admin.activities.fields.changes'))
                    ->getStateUsing(fn (Activity $record): string => $record->getChangesSummary())
                    ->placeholder('-')
                    ->toggleable()
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('event')
                    ->label(__('admin.activities.fields.event'))
                    ->options([
                        'created' => __('admin.activities.events.created'),
                        'updated' => __('admin.activities.events.updated'),
                        'deleted' => __('admin.activities.events.deleted'),
                        'approved' => __('admin.activities.events.approved'),
                        'rejected' => __('admin.activities.events.rejected'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
