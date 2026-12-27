<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\Accounts\PrepareUserAccountData;
use App\Filament\Resources\Users\Actions\UserEmploymentStatusActions;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        /** @var User $target */
        $target = $this->getRecord();

        return app(PrepareUserAccountData::class)->handle($data, $actor, $target);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            UserEmploymentStatusActions::toggle(),
            DeleteAction::make()
                ->visible(fn (User $record): bool => ! $record->hasWorkSessions()),
        ];
    }
}
