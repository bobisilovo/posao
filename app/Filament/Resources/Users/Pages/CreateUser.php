<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\Accounts\PrepareUserAccountData;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        return app(PrepareUserAccountData::class)->handle($data, $actor);
    }
}
