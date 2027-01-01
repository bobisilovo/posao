<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AbsenceType: string implements HasColor, HasLabel
{
    case Annual = 'annual';
    case Sick = 'sick';

    public function getLabel(): string
    {
        return __('messages.absences.types.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Annual => 'info',
            self::Sick => 'warning',
        };
    }

    public function requiresCertificate(): bool
    {
        return $this === self::Sick;
    }
}
