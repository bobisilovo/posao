<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\User;
use App\Support\Transliteration;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        $assignableRoles = UserRole::assignableBy($actor);

        return $schema
            ->components([
                Section::make(__('admin.users.sections.account'))
                    ->schema([
                        TextInput::make('first_name')
                            ->label(__('admin.users.fields.first_name'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                            ->required()
                            ->maxLength(255)
                            ->autocomplete('given-name'),
                        TextInput::make('last_name')
                            ->label(__('admin.users.fields.last_name'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                            ->required()
                            ->maxLength(255)
                            ->autocomplete('family-name'),
                        TextInput::make('email')
                            ->label(__('admin.users.fields.email'))
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->mutateStateForValidationUsing(fn (?string $state): ?string => self::normalizeEmail($state))
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::normalizeEmail($state))
                            ->autocomplete('email'),
                        TextInput::make('phone')
                            ->label(__('admin.users.fields.phone'))
                            ->tel()
                            ->maxLength(30)
                            ->autocomplete('tel'),
                        TextInput::make('address')
                            ->label(__('admin.users.fields.address'))
                            ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                            ->maxLength(255)
                            ->autocomplete('street-address')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.users.sections.access'))
                    ->schema([
                        Select::make('role')
                            ->label(__('admin.users.fields.role'))
                            ->options(collect($assignableRoles)
                                ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])
                                ->all())
                            ->default($assignableRoles[0]->value ?? UserRole::Employee->value)
                            ->required()
                            ->live()
                            ->disabled(fn (?User $record): bool => $record?->is($actor) ?? false)
                            ->helperText(fn (?User $record): ?string => $record?->is($actor) ? __('admin.users.helpers.role_self') : null)
                            ->visible(fn (): bool => count($assignableRoles) > 1),

                        Select::make('institution_id')
                            ->label(__('admin.users.fields.institution'))
                            ->relationship('institution', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Institution $record): string => Transliteration::forLocale($record->name))
                            ->searchable()
                            ->preload()
                            ->placeholder(__('admin.users.fields.institution_placeholder'))
                            ->helperText(fn (): ?string => in_array($actor->role, [UserRole::Admin, UserRole::Director], true)
                                ? __('admin.users.helpers.institution_auto')
                                : null)
                            ->visible(fn (Get $get): bool => $actor->role === UserRole::SuperAdmin
                                && self::roleFromState($get('role')) !== UserRole::SuperAdmin)
                            ->required(fn (Get $get): bool => self::roleFromState($get('role'))?->requiresInstitution() ?? false),

                        Toggle::make('is_active')
                            ->label(__('admin.users.fields.active'))
                            ->helperText(fn (?User $record): string => $record?->is($actor)
                                ? __('admin.users.helpers.self_active_locked')
                                : __('admin.users.helpers.active_hint'))
                            ->default(true)
                            ->disabled(fn (?User $record): bool => $record?->is($actor) ?? false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('admin.users.sections.password'))
                    ->schema([
                        TextInput::make('password')
                            ->label(__('admin.users.fields.password'))
                            ->password()
                            ->revealable()
                            ->rule(Password::defaults())
                            ->showAllValidationMessages()
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->same('password_confirmation')
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? __('admin.users.fields.password_hint') : null)
                            ->autocomplete('new-password')
                            ->live(debounce: 500),
                        TextInput::make('password_confirmation')
                            ->label(__('admin.users.fields.password_confirmation'))
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->required(fn (Get $get): bool => filled($get('password')))
                            ->visible(fn (Get $get): bool => filled($get('password')))
                            ->dehydrated(false)
                            ->autocomplete('new-password'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    private static function normalizeEmail(?string $state): ?string
    {
        return is_string($state) ? Str::lower(trim($state)) : $state;
    }

    private static function roleFromState(mixed $state): ?UserRole
    {
        if ($state instanceof UserRole) {
            return $state;
        }

        return is_string($state) ? UserRole::tryFrom($state) : null;
    }
}
