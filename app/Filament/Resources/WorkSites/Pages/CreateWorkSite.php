<?php

namespace App\Filament\Resources\WorkSites\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\WorkSites\WorkSiteResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateWorkSite extends CreateRecord
{
    protected static string $resource = WorkSiteResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('admin.work_sites.pages.create');
    }

    public function getBreadcrumb(): string
    {
        return __('admin.work_sites.pages.create');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label(__('admin.work_sites.actions.create'));
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        if ($actor->role !== UserRole::SuperAdmin) {
            $data['institution_id'] = $actor->institution_id;
        }

        return $data;
    }
}
