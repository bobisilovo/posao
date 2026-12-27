<?php

namespace App\Filament\Resources\WorkSessions\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\Transliteration;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkSessionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.work_sessions.sections.employee'))
                    ->schema([
                        TextEntry::make('employee')
                            ->label(__('admin.work_sessions.fields.employee'))
                            ->getStateUsing(fn (WorkSession $record): string => Transliteration::forLocale($record->user?->full_name ?? '-')),
                        TextEntry::make('institution.name')
                            ->label(__('admin.work_sessions.fields.institution'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->visible(fn (): bool => auth()->user() instanceof User && auth()->user()->role === UserRole::SuperAdmin),
                        TextEntry::make('approval_status')
                            ->label(__('admin.work_sessions.fields.approval_status'))
                            ->badge(),
                        TextEntry::make('activity_status')
                            ->label(__('admin.work_sessions.fields.activity_status'))
                            ->badge(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.work_sessions.sections.arrival'))
                    ->schema([
                        TextEntry::make('arrived_at')
                            ->label(__('admin.work_sessions.fields.arrived_at'))
                            ->dateTime('d.m.Y H:i:s'),
                        TextEntry::make('finished_at')
                            ->label(__('admin.work_sessions.fields.finished_at'))
                            ->dateTime('d.m.Y H:i:s')
                            ->placeholder('-'),
                        TextEntry::make('arrived_with_label')
                            ->label(__('admin.work_sessions.fields.arrived_with'))
                            ->getStateUsing(fn (WorkSession $record): string => $record->arrived_alone
                                ? __('admin.work_sessions.alone')
                                : Transliteration::forLocale($record->arrived_with))
                            ->placeholder('-'),
                        TextEntry::make('elapsed')
                            ->label(__('admin.work_sessions.fields.elapsed'))
                            ->getStateUsing(fn (WorkSession $record): string => self::formatDuration($record->elapsedSeconds())),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.work_sessions.sections.day_note'))
                    ->schema([
                        TextEntry::make('day_note')
                            ->label(__('admin.work_sessions.fields.day_note'))
                            ->getStateUsing(fn (WorkSession $record): array => $record->activityNoteLines())
                            ->listWithLineBreaks()
                            ->placeholder(__('admin.work_sessions.day_note.empty'))
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make(__('admin.work_sessions.sections.location'))
                    ->schema([
                        TextEntry::make('detected_location')
                            ->label(__('admin.work_sessions.fields.detected_location'))
                            ->getStateUsing(fn (WorkSession $record): string => self::formatCoordinates(
                                $record->detected_latitude,
                                $record->detected_longitude,
                            ))
                            ->placeholder('-'),
                        TextEntry::make('location')
                            ->label(__('admin.work_sessions.fields.location'))
                            ->getStateUsing(fn (WorkSession $record): string => self::formatCoordinates(
                                $record->latitude,
                                $record->longitude,
                            )),
                        TextEntry::make('location_accuracy')
                            ->label(__('admin.work_sessions.fields.location_accuracy'))
                            ->getStateUsing(fn (WorkSession $record): ?string => $record->accuracyLabel())
                            ->placeholder('-'),
                        TextEntry::make('location_adjustment')
                            ->label(__('admin.work_sessions.fields.location_adjustment'))
                            ->getStateUsing(fn (WorkSession $record): string => $record->usesManualLocation()
                                ? __('admin.work_sessions.manual_location')
                                : ($record->location_adjusted
                                    ? __('admin.work_sessions.location_adjusted_values', [
                                        'streets' => $record->street_offset,
                                        'numbers' => $record->number_offset,
                                    ])
                                    : __('admin.work_sessions.location_exact'))),
                        TextEntry::make('manual_street')
                            ->label(__('admin.work_sessions.fields.manual_address'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                        TextEntry::make('manual_house_number')
                            ->label(__('admin.work_sessions.fields.manual_house_number'))
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.work_sessions.sections.review'))
                    ->schema([
                        TextEntry::make('approved_by')
                            ->label(__('admin.work_sessions.fields.approved_by'))
                            ->getStateUsing(fn (WorkSession $record): ?string => $record->approvedBy?->full_name === null
                                ? null
                                : Transliteration::forLocale($record->approvedBy->full_name))
                            ->placeholder('-'),
                        TextEntry::make('approved_at')
                            ->label(__('admin.work_sessions.fields.approved_at'))
                            ->dateTime('d.m.Y H:i:s')
                            ->placeholder('-'),
                        TextEntry::make('rejected_by')
                            ->label(__('admin.work_sessions.fields.rejected_by'))
                            ->getStateUsing(fn (WorkSession $record): ?string => $record->rejectedBy?->full_name === null
                                ? null
                                : Transliteration::forLocale($record->rejectedBy->full_name))
                            ->placeholder('-'),
                        TextEntry::make('rejected_at')
                            ->label(__('admin.work_sessions.fields.rejected_at'))
                            ->dateTime('d.m.Y H:i:s')
                            ->placeholder('-'),
                        TextEntry::make('rejection_reason')
                            ->label(__('admin.work_sessions.fields.rejection_reason'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    private static function formatCoordinates(mixed $latitude, mixed $longitude): string
    {
        if ($latitude === null || $longitude === null) {
            return '-';
        }

        return number_format((float) $latitude, 7).', '.number_format((float) $longitude, 7);
    }

    private static function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainingSeconds = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $remainingSeconds);
    }
}
