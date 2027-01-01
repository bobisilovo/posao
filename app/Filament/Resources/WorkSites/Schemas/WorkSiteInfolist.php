<?php

namespace App\Filament\Resources\WorkSites\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WorkSite;
use App\Support\Transliteration;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkSiteInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.work_sites.sections.details'))
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('admin.work_sites.fields.name'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state)),
                        TextEntry::make('institution.name')
                            ->label(__('admin.work_sites.fields.institution'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->visible(fn (): bool => auth()->user() instanceof User && auth()->user()->role === UserRole::SuperAdmin),
                        TextEntry::make('address')
                            ->label(__('admin.work_sites.fields.address'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                        TextEntry::make('is_active')
                            ->label(__('admin.work_sites.fields.is_active'))
                            ->formatStateUsing(fn (bool $state): string => $state
                                ? __('admin.work_sites.statuses.active')
                                : __('admin.work_sites.statuses.inactive'))
                            ->badge()
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('work_sessions_count')
                            ->label(__('admin.work_sites.fields.work_sessions_count')),
                        TextEntry::make('created_at')
                            ->label(__('admin.users.fields.created_at'))
                            ->dateTime('d.m.Y H:i')
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.work_sites.sections.location'))
                    ->schema([
                        TextEntry::make('latitude')
                            ->label(__('admin.work_sites.fields.latitude'))
                            ->placeholder('-'),
                        TextEntry::make('longitude')
                            ->label(__('admin.work_sites.fields.longitude'))
                            ->placeholder('-'),
                        TextEntry::make('radius_meters')
                            ->label(__('admin.work_sites.fields.radius_meters'))
                            ->suffix(' m')
                            ->placeholder('-'),
                        TextEntry::make('coordinates')
                            ->label(__('admin.work_sites.fields.coordinates'))
                            ->getStateUsing(fn (WorkSite $record): ?string => $record->hasLocation()
                                ? number_format((float) $record->latitude, 7).', '.number_format((float) $record->longitude, 7)
                                : null)
                            ->url(fn (WorkSite $record): ?string => $record->hasLocation()
                                ? 'https://www.google.com/maps?q='.$record->latitude.','.$record->longitude
                                : null)
                            ->openUrlInNewTab()
                            ->color('primary')
                            ->placeholder('-'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
