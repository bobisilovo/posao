<?php

namespace App\Filament\Resources\Absences\Schemas;

use App\Enums\UserRole;
use App\Models\Absence;
use App\Models\User;
use App\Support\Transliteration;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AbsenceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.absences.sections.details'))
                    ->schema([
                        TextEntry::make('user.full_name')
                            ->label(__('admin.absences.fields.employee'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale((string) $state)),
                        TextEntry::make('institution.name')
                            ->label(__('admin.absences.fields.institution'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->visible(fn (): bool => auth()->user() instanceof User && auth()->user()->role === UserRole::SuperAdmin),
                        TextEntry::make('type')
                            ->label(__('admin.absences.fields.type'))
                            ->badge(),
                        TextEntry::make('status')
                            ->label(__('admin.absences.fields.status'))
                            ->badge(),
                        TextEntry::make('start_date')
                            ->label(__('admin.absences.fields.start_date'))
                            ->date('d.m.Y'),
                        TextEntry::make('end_date')
                            ->label(__('admin.absences.fields.end_date'))
                            ->date('d.m.Y'),
                        TextEntry::make('days')
                            ->label(__('admin.absences.fields.days'))
                            ->getStateUsing(fn (Absence $record): int => $record->daysCount()),
                        TextEntry::make('reason')
                            ->label(__('admin.absences.fields.reason'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('certificate')
                            ->label(__('admin.absences.fields.certificate'))
                            ->placeholder('-')
                            ->getStateUsing(fn (Absence $record): ?string => $record->hasCertificate() ? basename((string) $record->certificate_path) : null)
                            ->url(fn (Absence $record): ?string => $record->hasCertificate() ? route('absences.certificate', $record) : null)
                            ->openUrlInNewTab()
                            ->color('primary')
                            ->visible(fn (Absence $record): bool => $record->hasCertificate()),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.absences.sections.review'))
                    ->schema([
                        TextEntry::make('reviewedBy.full_name')
                            ->label(__('admin.absences.fields.reviewed_by'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                        TextEntry::make('reviewed_at')
                            ->label(__('admin.absences.fields.reviewed_at'))
                            ->dateTime('d.m.Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('review_note')
                            ->label(__('admin.absences.fields.review_note'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
