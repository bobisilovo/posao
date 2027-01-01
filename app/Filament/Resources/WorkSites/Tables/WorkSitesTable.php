<?php

namespace App\Filament\Resources\WorkSites\Tables;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Transliteration;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WorkSitesTable
{
    public static function configure(Table $table): Table
    {
        $actor = auth()->user();

        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.work_sites.fields.name'))
                    ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale($state))
                    ->sortable(),
                TextColumn::make('institution.name')
                    ->label(__('admin.work_sites.fields.institution'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->searchable()
                    ->placeholder('-')
                    ->visible(fn (): bool => $actor instanceof User && $actor->role === UserRole::SuperAdmin),
                TextColumn::make('address')
                    ->label(__('admin.work_sites.fields.address'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->searchable()
                    ->limit(45)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('radius_meters')
                    ->label(__('admin.work_sites.fields.radius_meters'))
                    ->suffix(' m')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('admin.work_sites.fields.is_active'))
                    ->boolean(),
                TextColumn::make('work_sessions_count')
                    ->label(__('admin.work_sites.fields.work_sessions_count'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('latitude')
                    ->label(__('admin.work_sites.fields.location'))
                    ->getStateUsing(fn ($record): ?string => $record->hasLocation()
                        ? number_format((float) $record->latitude, 6).', '.number_format((float) $record->longitude, 6)
                        : null)
                    ->placeholder('-')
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
                        foreach (['name', 'address'] as $column) {
                            $query->orWhere($column, 'like', "%{$variant}%");
                        }

                        $query->orWhereHas('institution', function (Builder $query) use ($variant): void {
                            $query->where('name', 'like', "%{$variant}%");
                        });
                    }
                });
            })
            ->toolbarActions([]);
    }
}
