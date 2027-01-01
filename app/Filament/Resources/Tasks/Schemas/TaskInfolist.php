<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;
use App\Support\Transliteration;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TaskInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.tasks.sections.details'))
                    ->schema([
                        TextEntry::make('title')
                            ->label(__('admin.tasks.fields.title')),
                        TextEntry::make('status')
                            ->label(__('admin.tasks.fields.status'))
                            ->badge(),
                        TextEntry::make('assignees_list')
                            ->label(__('admin.tasks.fields.assignees'))
                            ->getStateUsing(function (Task $record): array {
                                $names = $record->assignees
                                    ->map(fn (User $user): string => Transliteration::forLocale($user->full_name))
                                    ->filter()
                                    ->values()
                                    ->all();

                                if ($names === [] && $record->assignedTo !== null) {
                                    $names = [Transliteration::forLocale($record->assignedTo->full_name)];
                                }

                                return $names;
                            })
                            ->listWithLineBreaks()
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('due_date')
                            ->label(__('admin.tasks.fields.due_date'))
                            ->date('d.m.Y')
                            ->placeholder('-'),
                        TextEntry::make('description')
                            ->label(__('admin.tasks.fields.description'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('createdBy.full_name')
                            ->label(__('admin.tasks.fields.created_by'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->placeholder('-'),
                        TextEntry::make('completed_at')
                            ->label(__('admin.tasks.fields.completed_at'))
                            ->dateTime('d.m.Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('institution.name')
                            ->label(__('admin.tasks.fields.institution'))
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                            ->visible(fn (): bool => auth()->user() instanceof User && auth()->user()->role === UserRole::SuperAdmin),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
