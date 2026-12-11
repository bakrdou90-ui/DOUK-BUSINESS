<?php

namespace App\Actions\Invoicing;

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Invoice;
use App\Services\Accounting\AutoPosting;
use App\Services\DocumentLines;
use App\Services\SequenceService;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;

/**
 * Annulation d'une facture émise et non payée. Une facture client n'est jamais supprimée :
 * un avoir (AV) du même montant est émis et imputé sur elle ; le stock sorti à l'émission est remis en place.
 * Une facture fournisseur est simplement marquée annulée.
 */
class CancelInvoice
{
    public function __construct(
        private readonly DocumentLines $lines,
        private readonly SequenceService $sequences,
        private readonly StockService $stock,
        private readonly AutoPosting $posting,
    ) {}

    /**
     * @return Invoice|null l'avoir créé (factures clients)
     */
    public function __invoke(Invoice $invoice, ?string $reason = null): ?Invoice
    {
        if ($invoice->isDraft()) {
            throw new BusinessRuleException('Un brouillon se supprime, il n\'a pas besoin d\'être annulé.');
        }
        if ($invoice->isCreditNote()) {
            throw new BusinessRuleException('Un avoir ne peut pas être annulé.');
        }
        if (! in_array($invoice->status, [InvoiceStatus::Issued], true) || (float) $invoice->amount_paid > 0) {
            throw new BusinessRuleException('Cette facture a déjà reçu des paiements (ou est annulée) : annulez d\'abord les paiements.');
        }

        return DB::transaction(function () use ($invoice, $reason) {
            $invoice->load(['lines.product', 'warehouse', 'customer']);
            $invoice->update(['status' => InvoiceStatus::Cancelled, 'cancelled_at' => now()]);

            if ($invoice->kind === InvoiceKind::Supplier) {
                $this->posting->cancel($invoice);

                return null;
            }

            $number = $this->sequences->next($invoice->company_id, InvoiceKind::CreditNote->sequence());
            $credit = Invoice::create([
                'kind' => InvoiceKind::CreditNote,
                'number' => $number,
                'status' => InvoiceStatus::Paid, // entièrement imputé sur la facture annulée
                'customer_id' => $invoice->customer_id,
                'sale_id' => $invoice->sale_id,
                'credited_invoice_id' => $invoice->id,
                'warehouse_id' => $invoice->warehouse_id,
                'user_id' => auth()->id(),
                'issued_on' => now()->toDateString(),
                'due_on' => now()->toDateString(),
                'reference' => $invoice->number,
                'notes' => trim("Annulation de la facture {$invoice->number}. ".($reason ?? '')),
                'issued_at' => now(),
                'stock_moved' => $invoice->stock_moved,
            ]);
            $this->lines->sync($credit, DocumentLines::copyable($invoice));
            $credit->update(['amount_paid' => $credit->total]);

            if ($invoice->stock_moved && $invoice->warehouse) {
                foreach ($invoice->lines as $line) {
                    if ($line->product?->track_stock) {
                        $this->stock->record($line->product, $invoice->warehouse, StockMovementType::In, (float) $line->quantity,
                            (float) $line->product->purchase_price, $number, "Avoir sur facture {$invoice->number}", $credit);
                    }
                }
            }

            $this->posting->invoice($credit->fresh());

            return $credit;
        });
    }
}
