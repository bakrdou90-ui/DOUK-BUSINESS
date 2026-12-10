<?php

namespace App\Enums;

/**
 * Documents de vente : le devis (proposition) puis la commande client (engagement, livrée en un ou plusieurs bons).
 */
enum SaleType: string
{
    case Quote = 'quote';
    case Order = 'order';

    public function label(): string
    {
        return match ($this) {
            self::Quote => 'Devis',
            self::Order => 'Commande',
        };
    }

    public function sequence(): SequenceType
    {
        return match ($this) {
            self::Quote => SequenceType::Quote,
            self::Order => SequenceType::SalesOrder,
        };
    }

    /** Segment d'URL : /sales/quotes, /sales/orders */
    public function slug(): string
    {
        return match ($this) {
            self::Quote => 'quotes',
            self::Order => 'orders',
        };
    }
}
