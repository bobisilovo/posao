<?php

namespace App\Filament\Resources\Activities\Schemas;

use App\Models\Activity;
use App\Support\Transliteration;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.activities.sections.details'))
                    ->schema([
                        TextEntry::make('created_at')
                            ->label(__('admin.activities.fields.created_at'))
                            ->dateTime('d.m.Y H:i:s'),
                        TextEntry::make('actor_name')
                            ->label(__('admin.activities.fields.actor'))
                            ->placeholder('-'),
                        TextEntry::make('event')
                            ->label(__('admin.activities.fields.event'))
                            ->badge()
                            ->formatStateUsing(fn (Activity $record): string => $record->getEventLabel()),
                        TextEntry::make('subject_label')
                            ->label(__('admin.activities.fields.subject'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                        TextEntry::make('institution.name')
                            ->label(__('admin.activities.fields.institution'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.activities.sections.changes'))
                    ->schema([
                        KeyValueEntry::make('changes')
                            ->label(__('admin.activities.fields.changes'))
                            ->state(fn (Activity $record): array => $record->getFormattedChanges())
                            ->placeholder(__('admin.activities.fields.no_changes')),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
