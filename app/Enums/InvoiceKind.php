<?php

namespace App\Enums;

enum InvoiceKind: string
{
    case Customer = 'customer_invoice';
    case CreditNote = 'customer_credit_note';
    case Supplier = 'supplier_invoice';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Facture',
            self::CreditNote => 'Avoir',
            self::Supplier => 'Facture fournisseur',
        };
    }

    public function sequence(): SequenceType
    {
        return match ($this) {
            self::Customer => SequenceType::Invoice,
            self::CreditNote => SequenceType::CreditNote,
            self::Supplier => SequenceType::SupplierInvoice,
        };
    }

    public function isPurchase(): bool
    {
        return $this === self::Supplier;
    }

    /** Segment d'URL : /invoices ou /supplier-invoices */
    public function routePrefix(): string
    {
        return $this->isPurchase() ? 'supplier-invoices' : 'invoices';
    }
}
