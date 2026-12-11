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
    case PurchaseOrder = 'purchase_order';
    case Receipt = 'receipt';
    case Invoice = 'invoice';
    case CreditNote = 'credit_note';
    case SupplierInvoice = 'supplier_invoice';
    case PaymentIn = 'payment_in';
    case PaymentOut = 'payment_out';
    case Transfer = 'transfer';
    case JournalEntry = 'journal_entry';
    case Employee = 'employee';
    case Payslip = 'payslip';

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
            self::PurchaseOrder => 'BCF',
            self::Receipt => 'BR',
            self::Invoice => 'FAC',
            self::CreditNote => 'AV',
            self::SupplierInvoice => 'FF',
            self::PaymentIn => 'ENC',
            self::PaymentOut => 'DEC',
            self::Transfer => 'VIR',
            self::JournalEntry => 'EC',
            self::Employee => 'EMP',
            self::Payslip => 'BP',
        };
    }

    /** Les documents comptables repartent à 1 chaque année ; les références produits, jamais. */
    public function resetsYearly(): bool
    {
        return match ($this) {
            self::Product, self::Customer, self::Supplier, self::Employee => false,
            default => true,
        };
    }

    public function format(int $number, string $period): string
    {
        $padded = str_pad((string) $number, 5, '0', STR_PAD_LEFT);

        return $period !== '' ? "{$this->prefix()}-{$period}-{$padded}" : "{$this->prefix()}-{$padded}";
    }
}
