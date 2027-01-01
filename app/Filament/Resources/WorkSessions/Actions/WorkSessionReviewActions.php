<?php

namespace App\Filament\Resources\WorkSessions\Actions;

use App\Actions\WorkSessions\ApproveWorkSession;
use App\Actions\WorkSessions\RejectWorkSession;
use App\Models\User;
use App\Models\WorkSession;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class WorkSessionReviewActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label(__('admin.work_sessions.actions.approve'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(__('admin.work_sessions.actions.approve_heading'))
            ->modalDescription(__('admin.work_sessions.actions.approve_description'))
            ->modalSubmitActionLabel(__('admin.work_sessions.actions.approve'))
            ->visible(fn (WorkSession $record): bool => $record->isPending())
            ->action(function (WorkSession $record): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    abort(403);
                }

                try {
                    app(ApproveWorkSession::class)->handle($record, $actor);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title(collect($exception->errors())->flatten()->first() ?? $exception->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title(__('admin.work_sessions.notifications.approved'))
                    ->success()
                    ->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label(__('admin.work_sessions.actions.reject'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalHeading(__('admin.work_sessions.actions.reject_heading'))
            ->modalDescription(__('admin.work_sessions.actions.reject_description'))
            ->modalSubmitActionLabel(__('admin.work_sessions.actions.reject'))
            ->schema([
                Textarea::make('rejection_reason')
                    ->label(__('admin.work_sessions.fields.rejection_reason'))
                    ->required()
                    ->rows(4)
                    ->maxLength(1000),
            ])
            ->visible(fn (WorkSession $record): bool => $record->isPending())
            ->action(function (WorkSession $record, array $data): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    abort(403);
                }

                try {
                    app(RejectWorkSession::class)->handle($record, $actor, (string) ($data['rejection_reason'] ?? ''));
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title(collect($exception->errors())->flatten()->first() ?? $exception->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title(__('admin.work_sessions.notifications.rejected'))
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
            self::approve(),
            self::reject(),
            WorkSessionCopyAction::make(),
        ];
    }
}
