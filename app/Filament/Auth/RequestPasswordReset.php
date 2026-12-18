<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Str;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()
            ->dehydrateStateUsing(fn (?string $state): ?string => self::normalizeEmail($state));
    }

    private static function normalizeEmail(?string $state): ?string
    {
        return is_string($state) ? Str::lower(trim($state)) : $state;
    }
}
