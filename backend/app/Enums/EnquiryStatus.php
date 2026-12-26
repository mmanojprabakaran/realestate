<?php

namespace App\Enums;

enum EnquiryStatus: string
{
    case NEW = 'NEW';
    case PENDING_REVIEW = 'PENDING_REVIEW';
    case ASSIGNED = 'ASSIGNED';
    case CONTACTED = 'CONTACTED';
    case INTERESTED = 'INTERESTED';
    case FOLLOW_UP = 'FOLLOW_UP';
    case SITE_VISIT_SCHEDULED = 'SITE_VISIT_SCHEDULED';
    case SITE_VISIT_COMPLETED = 'SITE_VISIT_COMPLETED';
    case NEGOTIATION = 'NEGOTIATION';
    case WON = 'WON';
    case LOST = 'LOST';

    public function label(): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $this->value)));
    }

    public function isTerminal(): bool
    {
        return $this === self::WON || $this === self::LOST;
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return array_values(array_map(
            fn (self $s) => $s->value,
            array_filter(self::cases(), fn (self $s) => ! $s->isTerminal())
        ));
    }
}
