<?php

namespace App\Filament\Resources\WorkSessions\Actions;

use App\Actions\WorkSessions\CopyWorkSession;
use App\Enums\UserRole;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\Transliteration;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class WorkSessionCopyAction
{
    public static function make(): Action
    {
        return Action::make('copySession')
            ->label(__('admin.work_sessions.actions.copy'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('info')
            ->modalHeading(__('admin.work_sessions.actions.copy_heading'))
            ->modalDescription(__('admin.work_sessions.actions.copy_description'))
            ->modalSubmitActionLabel(__('admin.work_sessions.actions.copy'))
            ->visible(fn (WorkSession $record): bool => auth()->user() instanceof User
                && auth()->user()->can('copy', $record))
            ->schema([
                Select::make('employee_ids')
                    ->label(__('admin.work_sessions.fields.copy_employees'))
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->required()
                    ->options(fn (WorkSession $record): array => self::employeeOptions($record)),
            ])
            ->action(function (WorkSession $record, array $data): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    abort(403);
                }

                try {
                    $result = app(CopyWorkSession::class)->handle(
                        $record,
                        $actor,
                        (array) ($data['employee_ids'] ?? []),
                    );
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title(collect($exception->errors())->flatten()->first() ?? $exception->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                $title = __('admin.work_sessions.notifications.copied', ['count' => $result['created']]);

                if ($result['skipped'] > 0) {
                    $title .= ' '.__('admin.work_sessions.notifications.copy_skipped', ['count' => $result['skipped']]);
                }

                Notification::make()
                    ->title($title)
                    ->body($result['skipped_names'] === []
                        ? null
                        : __('admin.work_sessions.notifications.copy_skipped_names', [
                            'names' => implode(', ', array_map(
                                fn (string $name): string => Transliteration::forLocale($name),
                                $result['skipped_names'],
                            )),
                        ]))
                    ->success()
                    ->send();
            });
    }

    /**
     * @return array<int, string>
     */
    private static function employeeOptions(WorkSession $record): array
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return [];
        }

        $query = User::query()
            ->where('role', UserRole::Employee->value)
            ->where('is_active', true)
            ->whereNotNull('institution_id')
            ->whereKeyNot($record->user_id)
            ->orderBy('first_name')
            ->orderBy('last_name');

        if ($actor->role !== UserRole::SuperAdmin) {
            $query->where('institution_id', $record->institution_id);
        }

        return $query->get()
            ->mapWithKeys(fn (User $employee): array => [
                $employee->getKey() => Transliteration::forLocale($employee->full_name).' ('.$employee->email.')',
            ])
            ->all();
    }
}
