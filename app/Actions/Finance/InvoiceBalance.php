<?php

namespace App\Actions\Finance;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Payment;

/**
 * Recalcule le montant payé et l'état d'une facture à partir de ses imputations validées.
 */
class InvoiceBalance
{
    public static function refresh(Invoice $invoice): void
    {
        $paid = round((float) $invoice->allocations()
            ->whereHas('payment', fn ($q) => $q->where('status', Payment::STATUS_VALIDATED))
            ->sum('amount'), 2);

        $status = match (true) {
            $paid <= 0 => InvoiceStatus::Issued,
            $paid >= round((float) $invoice->total, 2) - 0.009 => InvoiceStatus::Paid,
            default => InvoiceStatus::PartiallyPaid,
        };

        $invoice->update(['amount_paid' => $paid, 'status' => $status]);
    }
}
