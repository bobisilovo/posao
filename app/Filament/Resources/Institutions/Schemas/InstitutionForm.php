<?php

namespace App\Filament\Resources\Institutions\Schemas;

use App\Support\Transliteration;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class InstitutionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.institutions.sections.details'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('admin.institutions.fields.name'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label(__('admin.institutions.fields.email'))
                            ->email()
                            ->maxLength(255)
                            ->mutateStateForValidationUsing(fn (?string $state): ?string => self::normalizeEmail($state))
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::normalizeEmail($state)),
                        TextInput::make('phone')
                            ->label(__('admin.institutions.fields.phone'))
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('address')
                            ->label(__('admin.institutions.fields.address'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    private static function normalizeEmail(?string $state): ?string
    {
        return is_string($state) ? Str::lower(trim($state)) : $state;
    }
}
