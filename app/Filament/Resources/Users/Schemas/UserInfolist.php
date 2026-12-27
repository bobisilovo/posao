<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Transliteration;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.users.sections.account'))
                    ->schema([
                        TextEntry::make('first_name')
                            ->label(__('admin.users.fields.first_name'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state)),
                        TextEntry::make('last_name')
                            ->label(__('admin.users.fields.last_name'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state)),
                        TextEntry::make('email')
                            ->label(__('admin.users.fields.email')),
                        TextEntry::make('phone')
                            ->label(__('admin.users.fields.phone'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                        TextEntry::make('address')
                            ->label(__('admin.users.fields.address'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('created_at')
                            ->label(__('admin.users.fields.created_at'))
                            ->dateTime()
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.users.sections.access'))
                    ->schema([
                        TextEntry::make('role')
                            ->label(__('admin.users.fields.role'))
                            ->badge(),
                        TextEntry::make('is_active')
                            ->label(__('admin.users.fields.status'))
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state
                                ? __('admin.users.statuses.active')
                                : __('admin.users.statuses.inactive'))
                            ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                        TextEntry::make('institution.name')
                            ->label(__('admin.users.fields.institution'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-')
                            ->visible(fn (): bool => auth()->user() instanceof User && auth()->user()->role === UserRole::SuperAdmin),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
