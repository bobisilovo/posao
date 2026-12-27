<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Models\User;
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
        $actor = auth()->user();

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
                TextColumn::make('is_active')
                    ->label(__('admin.users.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state
                        ? __('admin.users.statuses.active')
                        : __('admin.users.statuses.inactive'))
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                    ->sortable(),
                TextColumn::make('institution.name')
                    ->label(__('admin.users.fields.institution'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable()
                    ->visible(fn (): bool => $actor instanceof User && $actor->role === UserRole::SuperAdmin),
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
                $variants = Transliteration::searchVariants($search);

                $query->where(function (Builder $query) use ($variants): void {
                    foreach ($variants as $variant) {
                        foreach (['first_name', 'last_name', 'email', 'phone'] as $column) {
                            $query->orWhere($column, 'like', "%{$variant}%");
                        }
                    }

                    $query->orWhereHas('institution', function (Builder $query) use ($variants): void {
                        foreach ($variants as $variant) {
                            $query->orWhere('name', 'like', "%{$variant}%");
                        }
                    });
                });
            })
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (User $record): bool => ! $record->hasWorkSessions()),
            ])
            ->toolbarActions([]);
    }
}
