<?php

namespace App\Enums;

/**
 * Facture : brouillon (sans numéro, supprimable) → émise (numérotée, non modifiable) → payée en partie → payée.
 * Une facture émise sans paiement s'annule par un avoir.
 */
enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Issued => 'À payer',
            self::PartiallyPaid => 'Payée en partie',
            self::Paid => 'Payée',
            self::Cancelled => 'Annulée',
        };
    }

    public function pill(): string
    {
        return match ($this) {
            self::Draft => 'pill-muted',
            self::Issued => 'pill-info',
            self::PartiallyPaid => 'pill-warning',
            self::Paid => 'pill-success',
            self::Cancelled => 'pill-danger',
        };
    }

    /** États pour lesquels un reste à payer existe. */
    public static function open(): array
    {
        return [self::Issued, self::PartiallyPaid];
    }
}
