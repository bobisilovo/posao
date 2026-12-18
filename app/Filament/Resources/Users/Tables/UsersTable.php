<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Support\Transliteration;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('first_name')
                    ->label(__('admin.users.fields.first_name'))
                    ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('last_name')
                    ->label(__('admin.users.fields.last_name'))
                    ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('admin.users.fields.email'))
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('admin.users.fields.phone'))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('role')
                    ->label(__('admin.users.fields.role'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('institution.name')
                    ->label(__('admin.users.fields.institution'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('admin.users.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label(__('admin.users.filters.role'))
                    ->options(collect(UserRole::cases())
                        ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])
                        ->all()),
            ])
            ->searchUsing(function (Builder $query, string $search): void {
                $term = Transliteration::toLatin($search);

                $query->where(function (Builder $query) use ($search, $term): void {
                    $query->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhereHas('institution', fn (Builder $query): Builder => $query->where('name', 'like', "%{$term}%"));
                });
            })
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
