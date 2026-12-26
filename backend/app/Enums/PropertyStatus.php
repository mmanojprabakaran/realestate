<?php

namespace App\Enums;

enum PropertyStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING_APPROVAL = 'PENDING_APPROVAL';
    case CHANGES_REQUESTED = 'CHANGES_REQUESTED';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case SUSPENDED = 'SUSPENDED';
    case ARCHIVED = 'ARCHIVED';

    public function label(): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $this->value)));
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'secondary',
            self::PENDING_APPROVAL => 'warning',
            self::CHANGES_REQUESTED => 'info',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
            self::SUSPENDED => 'dark',
            self::ARCHIVED => 'light',
        };
    }

    /** Statuses in which the seller may still edit the property. */
    public function isSellerEditable(): bool
    {
        return in_array($this, [self::DRAFT, self::CHANGES_REQUESTED, self::REJECTED, self::APPROVED], true);
    }
}
