<?php

namespace App\Enums;

enum CustomerType: string
{
    case Company = 'company';
    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::Company => 'Entreprise',
            self::Individual => 'Particulier',
        };
    }
}
