<?php

namespace App\Enums;

/**
 * Nature d'une opération de trésorerie.
 */
enum PaymentKind: string
{
    case CustomerPayment = 'customer_payment';
    case SupplierPayment = 'supplier_payment';
    case Income = 'income';
    case Expense = 'expense';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case SalaryPayment = 'salary_payment';

    public function label(): string
    {
        return match ($this) {
            self::CustomerPayment => 'Règlement client',
            self::SupplierPayment => 'Paiement fournisseur',
            self::Income => 'Autre recette',
            self::Expense => 'Dépense',
            self::TransferOut => 'Virement émis',
            self::TransferIn => 'Virement reçu',
            self::SalaryPayment => 'Paiement de salaire',
        };
    }

    public function isIncoming(): bool
    {
        return in_array($this, [self::CustomerPayment, self::Income, self::TransferIn], true);
    }

    public function isTransfer(): bool
    {
        return in_array($this, [self::TransferOut, self::TransferIn], true);
    }

    public function sequence(): SequenceType
    {
        return match (true) {
            $this->isTransfer() => SequenceType::Transfer,
            $this->isIncoming() => SequenceType::PaymentIn,
            default => SequenceType::PaymentOut,
        };
    }

    /** Natures saisissables depuis le formulaire « Nouvelle opération ». */
    public static function entry(): array
    {
        return [self::CustomerPayment, self::SupplierPayment, self::Income, self::Expense];
    }
}
