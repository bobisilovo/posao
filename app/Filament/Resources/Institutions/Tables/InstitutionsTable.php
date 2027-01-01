<?php

namespace App\Filament\Resources\Institutions\Tables;

use App\Support\Transliteration;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InstitutionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.institutions.fields.name'))
                    ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('address')
                    ->label(__('admin.institutions.fields.address'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('phone')
                    ->label(__('admin.institutions.fields.phone'))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('email')
                    ->label(__('admin.institutions.fields.email'))
                    ->searchable()
                    ->copyable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('radius_meters')
                    ->label(__('admin.institutions.fields.radius_meters'))
                    ->suffix(' m')
                    ->sortable(),
                TextColumn::make('latitude')
                    ->label(__('admin.institutions.fields.location'))
                    ->getStateUsing(fn ($record): ?string => $record->hasLocation()
                        ? number_format((float) $record->latitude, 6).', '.number_format((float) $record->longitude, 6)
                        : null)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('users_count')
                    ->label(__('admin.institutions.fields.users_count'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('admin.users.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->searchUsing(function (Builder $query, string $search): void {
                $variants = Transliteration::searchVariants($search);

                $query->where(function (Builder $query) use ($variants): void {
                    foreach ($variants as $variant) {
                        foreach (['name', 'address', 'email', 'phone'] as $column) {
                            $query->orWhere($column, 'like', "%{$variant}%");
                        }
                    }
                });
            })
            ->toolbarActions([]);
    }
}
