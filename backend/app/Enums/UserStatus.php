<?php

namespace App\Enums;

enum UserStatus: string
{
    case PENDING = 'PENDING';
    case ACTIVE = 'ACTIVE';
    case INACTIVE = 'INACTIVE';
    case BLOCKED = 'BLOCKED';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function color(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::PENDING => 'warning',
            self::INACTIVE => 'secondary',
            self::BLOCKED => 'danger',
        };
    }
}
