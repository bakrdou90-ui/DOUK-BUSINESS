<?php

namespace App\Enums;

/**
 * Journaux comptables créés pour chaque entreprise.
 */
enum JournalType: string
{
    case Sales = 'VT';
    case Purchases = 'AC';
    case Cash = 'CA';
    case Bank = 'BQ';
    case Payroll = 'PA';
    case Miscellaneous = 'OD';

    public function label(): string
    {
        return match ($this) {
            self::Sales => 'Journal des ventes',
            self::Purchases => 'Journal des achats',
            self::Cash => 'Journal de caisse',
            self::Bank => 'Journal de banque',
            self::Payroll => 'Journal de paie',
            self::Miscellaneous => 'Opérations diverses',
        };
    }
}
