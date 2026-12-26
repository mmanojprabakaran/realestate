<?php

namespace App\Enums;

enum PublicationStatus: string
{
    case UNPUBLISHED = 'UNPUBLISHED';
    case SCHEDULED = 'SCHEDULED';
    case PUBLISHED = 'PUBLISHED';
    case EXPIRED = 'EXPIRED';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function color(): string
    {
        return match ($this) {
            self::UNPUBLISHED => 'secondary',
            self::SCHEDULED => 'info',
            self::PUBLISHED => 'success',
            self::EXPIRED => 'dark',
        };
    }
}
