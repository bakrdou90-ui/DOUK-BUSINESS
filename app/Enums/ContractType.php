<?php

namespace App\Enums;

enum ContractType: string
{
    case Permanent = 'cdi';
    case FixedTerm = 'cdd';
    case Internship = 'stage';
    case Daily = 'journalier';
    case Freelance = 'prestataire';

    public function label(): string
    {
        return match ($this) {
            self::Permanent => 'CDI',
            self::FixedTerm => 'CDD',
            self::Internship => 'Stage',
            self::Daily => 'Journalier',
            self::Freelance => 'Prestataire',
        };
    }
}
