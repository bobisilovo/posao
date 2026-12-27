<?php

namespace App\Filament\Resources\Institutions\Pages;

use App\Filament\Resources\Institutions\InstitutionResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreateInstitution extends CreateRecord
{
    protected static string $resource = InstitutionResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('admin.institutions.pages.create');
    }

    public function getBreadcrumb(): string
    {
        return __('admin.institutions.pages.create');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label(__('admin.institutions.actions.create'));
    }
}
