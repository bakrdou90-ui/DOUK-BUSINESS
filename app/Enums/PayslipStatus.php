<?php

namespace App\Enums;

enum PayslipStatus: string
{
    case Draft = 'draft';
    case Validated = 'validated';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Validated => 'Validé (à payer)',
            self::Paid => 'Payé',
            self::Cancelled => 'Annulé',
        };
    }

    public function pill(): string
    {
        return match ($this) {
            self::Draft => 'pill-muted',
            self::Validated => 'pill-info',
            self::Paid => 'pill-success',
            self::Cancelled => 'pill-danger',
        };
    }
}
