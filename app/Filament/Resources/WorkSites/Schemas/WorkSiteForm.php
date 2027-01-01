<?php

namespace App\Filament\Resources\WorkSites\Schemas;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use App\Services\GoogleMapsService;
use App\Support\Transliteration;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class WorkSiteForm
{
    public static function configure(Schema $schema): Schema
    {
        $actor = auth()->user();
        $isSuperAdmin = $actor instanceof User && $actor->role === UserRole::SuperAdmin;

        return $schema
            ->components([
                Section::make(__('admin.work_sites.sections.details'))
                    ->schema([
                        Select::make('institution_id')
                            ->label(__('admin.work_sites.fields.institution'))
                            ->relationship('institution', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Institution $record): string => Transliteration::forLocale($record->name))
                            ->searchable()
                            ->preload()
                            ->default($actor instanceof User ? $actor->institution_id : null)
                            ->required(fn (): bool => $isSuperAdmin)
                            ->visible(fn (): bool => $isSuperAdmin),
                        TextInput::make('name')
                            ->label(__('admin.work_sites.fields.name'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('address')
                            ->label(__('admin.work_sites.fields.address'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->suffixAction(
                                Action::make('geocodeAddress')
                                    ->label(__('admin.work_sites.actions.geocode'))
                                    ->icon(Heroicon::OutlinedMapPin)
                                    ->action(function (Get $get, Set $set): void {
                                        $address = trim((string) $get('address'));
                                        $maps = app(GoogleMapsService::class);

                                        if ($address === '') {
                                            Notification::make()
                                                ->title(__('admin.work_sites.notifications.address_required'))
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        if (! $maps->isConfigured()) {
                                            Notification::make()
                                                ->title(__('admin.work_sites.notifications.maps_not_configured'))
                                                ->danger()
                                                ->send();

                                            return;
                                        }

                                        $result = $maps->geocodeAddress($address);

                                        if ($result === null) {
                                            Notification::make()
                                                ->title(__('admin.work_sites.notifications.geocode_failed'))
                                                ->danger()
                                                ->send();

                                            return;
                                        }

                                        $set('latitude', number_format($result['latitude'], 7, '.', ''));
                                        $set('longitude', number_format($result['longitude'], 7, '.', ''));

                                        Notification::make()
                                            ->title(__('admin.work_sites.notifications.geocode_success'))
                                            ->body($result['address'])
                                            ->success()
                                            ->send();
                                    }),
                            ),
                        Toggle::make('is_active')
                            ->label(__('admin.work_sites.fields.is_active'))
                            ->helperText(__('admin.work_sites.fields.is_active_help'))
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.work_sites.sections.location'))
                    ->description(__('admin.work_sites.fields.location_help'))
                    ->schema([
                        TextInput::make('latitude')
                            ->label(__('admin.work_sites.fields.latitude'))
                            ->numeric()
                            ->step('any')
                            ->minValue(-90)
                            ->maxValue(90)
                            ->required()
                            ->placeholder('44.8123456'),
                        TextInput::make('longitude')
                            ->label(__('admin.work_sites.fields.longitude'))
                            ->numeric()
                            ->step('any')
                            ->minValue(-180)
                            ->maxValue(180)
                            ->required()
                            ->placeholder('20.4612345'),
                        TextInput::make('radius_meters')
                            ->label(__('admin.work_sites.fields.radius_meters'))
                            ->numeric()
                            ->integer()
                            ->minValue(5)
                            ->maxValue(200)
                            ->default(15)
                            ->required()
                            ->suffix('m')
                            ->helperText(__('admin.work_sites.fields.radius_help')),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }
}
