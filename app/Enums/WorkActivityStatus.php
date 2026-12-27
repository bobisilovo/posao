<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WorkActivityStatus: string implements HasColor, HasLabel
{
    case Working = 'working';
    case OnBreak = 'on_break';
    case OnErrand = 'on_errand';
    case Finished = 'finished';

    public function getLabel(): string
    {
        return __('admin.work_sessions.activities.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Working => 'success',
            self::OnBreak => 'warning',
            self::OnErrand => 'info',
            self::Finished => 'gray',
        };
    }
}
