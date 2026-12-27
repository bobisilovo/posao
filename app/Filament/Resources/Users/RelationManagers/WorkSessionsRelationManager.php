<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\WorkSessions\WorkSessionResource;
use App\Models\WorkSession;
use App\Support\Transliteration;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class WorkSessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'workSessions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.users.relations.work_sessions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('arrived_at')
            ->defaultSort('arrived_at', 'desc')
            ->columns([
                TextColumn::make('arrived_at')
                    ->label(__('admin.work_sessions.fields.arrived_at'))
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable(),
                TextColumn::make('approval_status')
                    ->label(__('admin.work_sessions.fields.approval_status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('activity_status')
                    ->label(__('admin.work_sessions.fields.activity_status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('arrived_with')
                    ->label(__('admin.work_sessions.fields.arrived_with'))
                    ->getStateUsing(fn (WorkSession $record): string => $record->arrived_alone
                        ? __('admin.work_sessions.alone')
                        : Transliteration::forLocale($record->arrived_with))
                    ->placeholder('-'),
                TextColumn::make('location_summary')
                    ->label(__('admin.work_sessions.fields.location'))
                    ->getStateUsing(fn (WorkSession $record): string => $record->locationSummary())
                    ->placeholder('-'),
                TextColumn::make('location_accuracy')
                    ->label(__('admin.work_sessions.fields.location_accuracy'))
                    ->getStateUsing(fn (WorkSession $record): ?string => $record->accuracyLabel())
                    ->placeholder('-'),
                TextColumn::make('day_note')
                    ->label(__('admin.work_sessions.fields.day_note'))
                    ->getStateUsing(fn (WorkSession $record): string => implode(' · ', $record->activityNoteLines()))
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('finished_at')
                    ->label(__('admin.work_sessions.fields.finished_at'))
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('-'),
                TextColumn::make('rejection_reason')
                    ->label(__('admin.work_sessions.fields.rejection_reason'))
                    ->placeholder('-')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->headerActions([])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (WorkSession $record): string => WorkSessionResource::getUrl('view', ['record' => $record])),
            ])
            ->toolbarActions([]);
    }
}
