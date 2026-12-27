<?php

namespace App\Filament\Resources\Users\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class UserEmploymentStatusActions
{
    public static function toggle(): Action
    {
        return Action::make('toggleEmploymentStatus')
            ->label(fn (User $record): string => $record->isActive()
                ? __('admin.users.actions.deactivate')
                : __('admin.users.actions.activate'))
            ->icon(fn (User $record): Heroicon => $record->isActive()
                ? Heroicon::OutlinedUserMinus
                : Heroicon::OutlinedUserPlus)
            ->color(fn (User $record): string => $record->isActive() ? 'danger' : 'success')
            ->requiresConfirmation()
            ->modalHeading(fn (User $record): string => $record->isActive()
                ? __('admin.users.actions.deactivate_heading')
                : __('admin.users.actions.activate_heading'))
            ->modalDescription(fn (User $record): string => $record->isActive()
                ? __('admin.users.actions.deactivate_description')
                : __('admin.users.actions.activate_description'))
            ->modalSubmitActionLabel(fn (User $record): string => $record->isActive()
                ? __('admin.users.actions.deactivate')
                : __('admin.users.actions.activate'))
            ->visible(function (User $record): bool {
                $actor = auth()->user();

                return $actor instanceof User
                    && ! $actor->is($record)
                    && $actor->can('update', $record);
            })
            ->action(function (User $record): void {
                $actor = auth()->user();
                abort_unless($actor instanceof User, 403);
                abort_if($actor->is($record), 403);
                abort_unless($actor->can('update', $record), 403);

                $record->forceFill(['is_active' => ! $record->isActive()])->save();

                Notification::make()
                    ->title(__('admin.users.notifications.status_updated'))
                    ->success()
                    ->send();
            });
    }
}
