<?php

namespace App\Enums;

enum AvailabilityStatus: string
{
    case AVAILABLE = 'AVAILABLE';
    case UNDER_NEGOTIATION = 'UNDER_NEGOTIATION';
    case SOLD = 'SOLD';
    case RENTED = 'RENTED';
    case UNAVAILABLE = 'UNAVAILABLE';

    public function label(): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $this->value)));
    }

    /** @return list<string> */
    public static function publiclyListable(): array
    {
        return [self::AVAILABLE->value, self::UNDER_NEGOTIATION->value];
    }
}
