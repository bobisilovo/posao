<?php

namespace App\Filament\Resources\Institutions\Schemas;

use App\Services\GoogleMapsService;
use App\Support\Transliteration;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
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
                            ->columnSpanFull()
                            ->suffixAction(
                                Action::make('geocodeAddress')
                                    ->label(__('admin.institutions.actions.geocode'))
                                    ->icon(Heroicon::OutlinedMapPin)
                                    ->action(function (Get $get, Set $set): void {
                                        $address = trim((string) $get('address'));
                                        $maps = app(GoogleMapsService::class);

                                        if ($address === '') {
                                            Notification::make()
                                                ->title(__('admin.institutions.notifications.address_required'))
                                                ->warning()
                                                ->send();

                                            return;
                                        }

                                        if (! $maps->isConfigured()) {
                                            Notification::make()
                                                ->title(__('admin.institutions.notifications.maps_not_configured'))
                                                ->danger()
                                                ->send();

                                            return;
                                        }

                                        $result = $maps->geocodeAddress($address);

                                        if ($result === null) {
                                            Notification::make()
                                                ->title(__('admin.institutions.notifications.geocode_failed'))
                                                ->danger()
                                                ->send();

                                            return;
                                        }

                                        $set('latitude', number_format($result['latitude'], 7, '.', ''));
                                        $set('longitude', number_format($result['longitude'], 7, '.', ''));

                                        Notification::make()
                                            ->title(__('admin.institutions.notifications.geocode_success'))
                                            ->body($result['address'])
                                            ->success()
                                            ->send();
                                    }),
                            ),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.institutions.sections.location'))
                    ->description(__('admin.institutions.fields.location_help'))
                    ->schema([
                        TextInput::make('latitude')
                            ->label(__('admin.institutions.fields.latitude'))
                            ->numeric()
                            ->step('any')
                            ->minValue(-90)
                            ->maxValue(90)
                            ->placeholder('44.8123456'),
                        TextInput::make('longitude')
                            ->label(__('admin.institutions.fields.longitude'))
                            ->numeric()
                            ->step('any')
                            ->minValue(-180)
                            ->maxValue(180)
                            ->placeholder('20.4612345'),
                        TextInput::make('radius_meters')
                            ->label(__('admin.institutions.fields.radius_meters'))
                            ->numeric()
                            ->integer()
                            ->minValue(5)
                            ->maxValue(200)
                            ->default(15)
                            ->required()
                            ->suffix('m')
                            ->helperText(__('admin.institutions.fields.radius_help')),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make(__('admin.institutions.work_time_title'))
                    ->schema([
                        TextInput::make('max_daily_hours')
                            ->label(__('admin.institutions.max_daily_hours'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(24)
                            ->step('0.25')
                            ->default(8)
                            ->suffix('h')
                            ->helperText(__('admin.institutions.max_daily_hours_help')),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
            ]);
    }

    private static function normalizeEmail(?string $state): ?string
    {
        return is_string($state) ? Str::lower(trim($state)) : $state;
    }
}
