<?php

namespace App\Enums;

enum LeaveStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Approved => 'Approuvé',
            self::Rejected => 'Refusé',
            self::Cancelled => 'Annulé',
        };
    }

    public function pill(): string
    {
        return match ($this) {
            self::Pending => 'pill-warning',
            self::Approved => 'pill-success',
            self::Rejected => 'pill-danger',
            self::Cancelled => 'pill-muted',
        };
    }
}
