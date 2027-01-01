<?php

namespace App\Filament\Resources\WorkSessions\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\GeoDistance;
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
                            ->getStateUsing(fn (WorkSession $record): ?string => $record->arrived_alone
                                ? __('admin.work_sessions.alone')
                                : Transliteration::forLocale($record->arrivedWithSummary() ?? ''))
                            ->placeholder('-'),
                        TextEntry::make('elapsed')
                            ->label(__('admin.work_sessions.fields.elapsed'))
                            ->getStateUsing(fn (WorkSession $record): string => self::formatDuration($record->elapsedSeconds())),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.work_sessions.hours_section'))
                    ->schema([
                        TextEntry::make('working_time')
                            ->label(__('admin.work_sessions.fields.working_time'))
                            ->getStateUsing(fn (WorkSession $record): string => self::formatDuration($record->workingSeconds())),
                        TextEntry::make('break_time')
                            ->label(__('admin.work_sessions.fields.break_time'))
                            ->getStateUsing(fn (WorkSession $record): string => self::formatDuration($record->breakSeconds()))
                            ->color('warning'),
                        TextEntry::make('errand_time')
                            ->label(__('admin.work_sessions.fields.errand_time'))
                            ->getStateUsing(fn (WorkSession $record): string => self::formatDuration($record->errandSeconds()))
                            ->color('info'),
                        TextEntry::make('recognized_hours')
                            ->label(__('admin.work_sessions.fields.recognized_hours'))
                            ->getStateUsing(fn (WorkSession $record): string => number_format($record->recognizedHours(), 2).' h')
                            ->badge()
                            ->color(fn (WorkSession $record): string => $record->isOvertime()
                                ? 'danger'
                                : ($record->hasManualHours() ? 'warning' : 'success')),
                        TextEntry::make('manual_hours_note')
                            ->label(__('admin.work_sessions.fields.hours_note'))
                            ->placeholder('-')
                            ->columnSpanFull()
                            ->visible(fn (WorkSession $record): bool => $record->hasManualHours()),
                        TextEntry::make('hours_adjusted_by')
                            ->label(__('admin.work_sessions.fields.hours_adjusted_by'))
                            ->getStateUsing(fn (WorkSession $record): ?string => $record->hoursAdjustedBy?->full_name === null
                                ? null
                                : Transliteration::forLocale($record->hoursAdjustedBy->full_name))
                            ->placeholder('-')
                            ->visible(fn (WorkSession $record): bool => $record->hasManualHours()),
                        TextEntry::make('hours_adjusted_at')
                            ->label(__('admin.work_sessions.fields.hours_adjusted_at'))
                            ->dateTime('d.m.Y H:i')
                            ->placeholder('-')
                            ->visible(fn (WorkSession $record): bool => $record->hasManualHours()),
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
                        TextEntry::make('detected_address')
                            ->label(__('admin.work_sessions.fields.detected_address'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                        TextEntry::make('selected_address')
                            ->label(__('admin.work_sessions.fields.selected_address'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                        TextEntry::make('distance_meters')
                            ->label(__('admin.work_sessions.fields.distance_meters'))
                            ->getStateUsing(fn (WorkSession $record): ?string => $record->distance_meters === null
                                ? null
                                : GeoDistance::format((float) $record->distance_meters))
                            ->placeholder('-'),
                        TextEntry::make('selected_distance_meters')
                            ->label(__('admin.work_sessions.fields.selected_distance_meters'))
                            ->getStateUsing(fn (WorkSession $record): ?string => $record->selected_distance_meters === null
                                ? null
                                : GeoDistance::format((float) $record->selected_distance_meters))
                            ->placeholder('-'),
                        TextEntry::make('work_site_name')
                            ->label(__('admin.work_sessions.fields.work_site'))
                            ->getStateUsing(fn (WorkSession $record): ?string => $record->workSiteNameLabel())
                            ->placeholder('-'),
                        TextEntry::make('workplace_radius_meters')
                            ->label(__('admin.work_sessions.fields.workplace_radius_meters'))
                            ->suffix(' m')
                            ->placeholder('-'),
                        TextEntry::make('location_adjustment')
                            ->label(__('admin.work_sessions.fields.location_adjustment'))
                            ->getStateUsing(function (WorkSession $record): string {
                                if ($record->usesManualLocation()) {
                                    return __('admin.work_sessions.manual_location');
                                }

                                if ($record->usesAddressCorrection()) {
                                    return $record->selectedAddressLabel() ?? __('admin.work_sessions.location_exact');
                                }

                                if ($record->location_adjusted) {
                                    return __('admin.work_sessions.location_adjusted_values', [
                                        'streets' => $record->street_offset,
                                        'numbers' => $record->number_offset,
                                    ]);
                                }

                                return __('admin.work_sessions.location_exact');
                            }),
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
                        TextEntry::make('copied_by')
                            ->label(__('admin.work_sessions.fields.copied_by'))
                            ->getStateUsing(fn (WorkSession $record): ?string => $record->copiedBy?->full_name === null
                                ? null
                                : Transliteration::forLocale($record->copiedBy->full_name))
                            ->placeholder('-'),
                        TextEntry::make('source_work_session_id')
                            ->label(__('admin.work_sessions.fields.copied_from'))
                            ->getStateUsing(function (WorkSession $record): ?string {
                                $source = $record->sourceWorkSession;

                                if ($source === null) {
                                    return null;
                                }

                                $employee = $source->user?->full_name;

                                return Transliteration::forLocale(trim(($employee ?? '-').' · '.$source->arrived_at?->format('d.m.Y H:i')));
                            })
                            ->placeholder('-'),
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
