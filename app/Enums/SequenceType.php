<?php

namespace App\Enums;

/**
 * Types de documents numérotés. Les phases suivantes ajouteront leurs types ici
 * (facture, devis, bon de commande, avoir…).
 */
enum SequenceType: string
{
    case Product = 'product';
    case StockTransfer = 'stock_transfer';

    public function prefix(): string
    {
        return match ($this) {
            self::Product => 'PRD',
            self::StockTransfer => 'TR',
        };
    }

    /** Les documents comptables repartent à 1 chaque année ; les références produits, jamais. */
    public function resetsYearly(): bool
    {
        return match ($this) {
            self::Product => false,
            self::StockTransfer => true,
        };
    }

    public function format(int $number, string $period): string
    {
        $padded = str_pad((string) $number, 5, '0', STR_PAD_LEFT);

        return $period !== '' ? "{$this->prefix()}-{$period}-{$padded}" : "{$this->prefix()}-{$padded}";
    }
}
