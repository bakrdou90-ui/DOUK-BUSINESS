<?php

namespace App\Enums;

enum TreasuryAccountType: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case MobileMoney = 'mobile_money';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Caisse',
            self::Bank => 'Banque',
            self::MobileMoney => 'Mobile money',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => '💵',
            self::Bank => '🏦',
            self::MobileMoney => '📱',
        };
    }
}
