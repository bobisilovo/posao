<?php

namespace App\Filament\Resources\WorkSessions\Actions;

use App\Models\User;
use App\Models\WorkSession;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class WorkSessionHoursActions
{
    public static function adjust(): Action
    {
        return Action::make('adjustHours')
            ->label(__('admin.work_sessions.actions.adjust_hours'))
            ->icon(Heroicon::OutlinedClock)
            ->color('warning')
            ->modalHeading(__('admin.work_sessions.actions.adjust_heading'))
            ->modalDescription(__('admin.work_sessions.actions.adjust_description'))
            ->modalSubmitActionLabel(__('admin.work_sessions.actions.adjust_hours'))
            ->visible(fn (WorkSession $record): bool => auth()->user() instanceof User
                && auth()->user()->can('copy', $record))
            ->schema([
                TextInput::make('recognized_hours')
                    ->label(__('admin.work_sessions.fields.recognized_hours'))
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(24)
                    ->step('0.25')
                    ->suffix('h')
                    ->default(fn (WorkSession $record): float => $record->manual_hours
                        ?? round($record->workingSeconds() / 3600, 2)),
                Textarea::make('hours_note')
                    ->label(__('admin.work_sessions.fields.hours_note'))
                    ->required()
                    ->rows(3)
                    ->maxLength(1000)
                    ->default(fn (WorkSession $record): ?string => $record->manual_hours_note)
                    ->helperText(__('admin.work_sessions.fields.hours_note_help')),
            ])
            ->action(function (WorkSession $record, array $data): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    abort(403);
                }

                Gate::forUser($actor)->authorize('copy', $record);

                $record->update([
                    'manual_hours' => round((float) $data['recognized_hours'], 2),
                    'manual_hours_note' => trim((string) $data['hours_note']),
                    'hours_adjusted_by_id' => $actor->getKey(),
                    'hours_adjusted_at' => now(),
                ]);

                Notification::make()
                    ->title(__('admin.work_sessions.notifications.hours_saved'))
                    ->success()
                    ->send();
            });
    }

    public static function reset(): Action
    {
        return Action::make('resetHours')
            ->label(__('admin.work_sessions.actions.reset_hours'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('admin.work_sessions.actions.reset_heading'))
            ->visible(fn (WorkSession $record): bool => $record->manual_hours !== null
                && auth()->user() instanceof User
                && auth()->user()->can('copy', $record))
            ->action(function (WorkSession $record): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    abort(403);
                }

                Gate::forUser($actor)->authorize('copy', $record);

                $record->update([
                    'manual_hours' => null,
                    'manual_hours_note' => null,
                    'hours_adjusted_by_id' => null,
                    'hours_adjusted_at' => null,
                ]);

                Notification::make()
                    ->title(__('admin.work_sessions.notifications.hours_reset'))
                    ->success()
                    ->send();
            });
    }

    /**
     * @return array<int, Action>
     */
    public static function all(): array
    {
        return [
            self::adjust(),
            self::reset(),
        ];
    }
}
