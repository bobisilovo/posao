<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\Accounts\PrepareUserAccountData;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('admin.users.pages.create');
    }

    public function getBreadcrumb(): string
    {
        return __('admin.users.pages.create');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label(__('admin.users.actions.create'));
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        return app(PrepareUserAccountData::class)->handle($data, $actor);
    }
}
