<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case MobileMoney = 'mobile_money';
    case BankTransfer = 'bank_transfer';
    case Check = 'check';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::MobileMoney => 'Mobile money (Wave, Orange Money…)',
            self::BankTransfer => 'Virement bancaire',
            self::Check => 'Chèque',
            self::Card => 'Carte bancaire',
        };
    }
}
