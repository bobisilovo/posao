<?php

namespace App\Filament\Resources\Institutions\Schemas;

use App\Support\Transliteration;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InstitutionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.institutions.sections.details'))
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('admin.institutions.fields.name'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state)),
                        TextEntry::make('email')
                            ->label(__('admin.institutions.fields.email'))
                            ->placeholder('-'),
                        TextEntry::make('phone')
                            ->label(__('admin.institutions.fields.phone'))
                            ->placeholder('-'),
                        TextEntry::make('address')
                            ->label(__('admin.institutions.fields.address'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                        TextEntry::make('users_count')
                            ->label(__('admin.institutions.fields.users_count')),
                        TextEntry::make('created_at')
                            ->label(__('admin.users.fields.created_at'))
                            ->dateTime()
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
