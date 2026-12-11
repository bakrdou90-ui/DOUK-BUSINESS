<?php

namespace App\Enums;

enum LeaveType: string
{
    case Paid = 'paid';
    case Sick = 'sick';
    case Unpaid = 'unpaid';
    case Maternity = 'maternity';
    case Family = 'family';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Congé payé',
            self::Sick => 'Maladie',
            self::Unpaid => 'Congé sans solde',
            self::Maternity => 'Maternité / paternité',
            self::Family => 'Événement familial',
        };
    }

    /** Seuls les congés payés sont décomptés du solde de congés. */
    public function countsAgainstBalance(): bool
    {
        return $this === self::Paid;
    }
}
