<?php

namespace App\Filament\Resources\Absences\Tables;

use App\Actions\Absences\ApproveAbsence;
use App\Actions\Absences\RejectAbsence;
use App\Enums\AbsenceStatus;
use App\Enums\AbsenceType;
use App\Enums\UserRole;
use App\Models\Absence;
use App\Models\User;
use App\Support\Transliteration;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class AbsencesTable
{
    public static function configure(Table $table): Table
    {
        $actor = auth()->user();

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.full_name')
                    ->label(__('admin.absences.fields.employee'))
                    ->formatStateUsing(fn (?string $state): string => Transliteration::forLocale((string) $state))
                    ->searchable(),
                TextColumn::make('institution.name')
                    ->label(__('admin.absences.fields.institution'))
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Transliteration::forLocale($state))
                    ->placeholder('-')
                    ->toggleable()
                    ->visible(fn (): bool => $actor instanceof User && $actor->role === UserRole::SuperAdmin),
                TextColumn::make('type')
                    ->label(__('admin.absences.fields.type'))
                    ->badge(),
                TextColumn::make('start_date')
                    ->label(__('admin.absences.fields.start_date'))
                    ->date('d.m.Y')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(__('admin.absences.fields.end_date'))
                    ->date('d.m.Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('admin.absences.fields.status'))
                    ->badge(),
                TextColumn::make('created_at')
                    ->label(__('admin.absences.fields.created_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.absences.fields.status'))
                    ->options(collect(AbsenceStatus::cases())
                        ->mapWithKeys(fn (AbsenceStatus $status): array => [$status->value => $status->getLabel()])
                        ->all()),
                SelectFilter::make('type')
                    ->label(__('admin.absences.fields.type'))
                    ->options(collect(AbsenceType::cases())
                        ->mapWithKeys(fn (AbsenceType $type): array => [$type->value => $type->getLabel()])
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make(),
                self::certificateAction(),
                self::approveAction(),
                self::rejectAction(),
            ])
            ->toolbarActions([]);
    }

    public static function certificateAction(): Action
    {
        return Action::make('certificate')
            ->label(__('admin.absences.actions.certificate'))
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->url(fn (Absence $record): string => route('absences.certificate', $record))
            ->openUrlInNewTab()
            ->visible(fn (Absence $record): bool => $record->hasCertificate());
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->label(__('admin.absences.actions.approve'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->modalHeading(__('admin.absences.actions.approve_heading'))
            ->modalDescription(__('admin.absences.actions.approve_description'))
            ->modalSubmitActionLabel(__('admin.absences.actions.approve'))
            ->schema([
                Textarea::make('review_note')
                    ->label(__('admin.absences.fields.review_note'))
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->visible(fn (Absence $record): bool => $record->isPending())
            ->action(function (Absence $record, array $data): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    abort(403);
                }

                try {
                    app(ApproveAbsence::class)->handle($record, $actor, $data['review_note'] ?? null);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title(collect($exception->errors())->flatten()->first() ?? $exception->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title(__('admin.absences.notifications.approved'))
                    ->success()
                    ->send();
            });
    }

    public static function rejectAction(): Action
    {
        return Action::make('reject')
            ->label(__('admin.absences.actions.reject'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalHeading(__('admin.absences.actions.reject_heading'))
            ->modalDescription(__('admin.absences.actions.reject_description'))
            ->modalSubmitActionLabel(__('admin.absences.actions.reject'))
            ->schema([
                Textarea::make('review_note')
                    ->label(__('admin.absences.fields.review_note'))
                    ->required()
                    ->rows(4)
                    ->maxLength(1000),
            ])
            ->visible(fn (Absence $record): bool => $record->isPending())
            ->action(function (Absence $record, array $data): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    abort(403);
                }

                try {
                    app(RejectAbsence::class)->handle($record, $actor, (string) ($data['review_note'] ?? ''));
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title(collect($exception->errors())->flatten()->first() ?? $exception->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title(__('admin.absences.notifications.rejected'))
                    ->success()
                    ->send();
            });
    }
}
