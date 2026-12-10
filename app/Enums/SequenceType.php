<?php

namespace App\Enums;

/**
 * Types de documents numérotés. Les phases suivantes ajouteront leurs types ici
 * (facture, avoir, bon de réception…).
 */
enum SequenceType: string
{
    case Product = 'product';
    case StockTransfer = 'stock_transfer';
    case Customer = 'customer';
    case Supplier = 'supplier';
    case Quote = 'quote';
    case SalesOrder = 'sales_order';
    case Delivery = 'delivery';

    public function prefix(): string
    {
        return match ($this) {
            self::Product => 'PRD',
            self::StockTransfer => 'TR',
            self::Customer => 'CLI',
            self::Supplier => 'FRN',
            self::Quote => 'DEV',
            self::SalesOrder => 'CMD',
            self::Delivery => 'BL',
        };
    }

    /** Les documents comptables repartent à 1 chaque année ; les références produits, jamais. */
    public function resetsYearly(): bool
    {
        return match ($this) {
            self::Product, self::Customer, self::Supplier => false,
            self::StockTransfer, self::Quote, self::SalesOrder, self::Delivery => true,
        };
    }

    public function format(int $number, string $period): string
    {
        $padded = str_pad((string) $number, 5, '0', STR_PAD_LEFT);

        return $period !== '' ? "{$this->prefix()}-{$period}-{$padded}" : "{$this->prefix()}-{$padded}";
    }
}
