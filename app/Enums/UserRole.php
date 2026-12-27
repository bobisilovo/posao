<?php

namespace App\Enums;

use App\Models\User;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Director = 'director';
    case Employee = 'employee';
    case User = 'user';

    public function label(): string
    {
        return $this->getLabel();
    }

    public function getLabel(): string
    {
        return __('admin.roles.'.$this->value);
    }

    public function getColor(): string
    {
        return $this->color();
    }

    public function color(): string
    {
        return match ($this) {
            self::SuperAdmin => 'danger',
            self::Admin => 'warning',
            self::Director => 'info',
            self::Employee => 'success',
            self::User => 'gray',
        };
    }

    public function canAccessPanel(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin, self::Director], true);
    }

    public function isStaff(): bool
    {
        return $this->canAccessPanel();
    }

    public function requiresInstitution(): bool
    {
        return in_array($this, [self::Admin, self::Director, self::Employee], true);
    }

    /**
     * Roles the given actor is allowed to assign to an account.
     *
     * @return list<self>
     */
    public static function assignableBy(User $actor): array
    {
        return match ($actor->role) {
            self::SuperAdmin => [self::SuperAdmin, self::Admin, self::Director, self::Employee],
            self::Admin => [self::Admin, self::Director, self::Employee],
            self::Director => [self::Employee],
            default => [],
        };
    }

    public function isAssignableBy(User $actor): bool
    {
        return in_array($this, self::assignableBy($actor), true);
    }
}
