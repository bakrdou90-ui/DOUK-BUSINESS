<?php

namespace App\Actions\Invoicing;

use App\Enums\InvoiceStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Invoice;
use App\Services\Accounting\AutoPosting;
use App\Services\SequenceService;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;

/**
 * Émission d'une facture : numéro définitif (sans trou, dans l'ordre d'émission), échéance calculée
 * selon le délai de paiement du client / fournisseur, et — pour une vente comptoir sans commande
 * avec un dépôt choisi — sortie du stock.
 */
class IssueInvoice
{
    public function __construct(
        private readonly SequenceService $sequences,
        private readonly StockService $stock,
        private readonly AutoPosting $posting,
    ) {}

    public function __invoke(Invoice $invoice): Invoice
    {
        if (! $invoice->isDraft()) {
            throw new BusinessRuleException('Cette facture est déjà émise.');
        }
        if ((float) $invoice->total <= 0) {
            throw new BusinessRuleException('Le montant de la facture doit être supérieur à zéro.');
        }

        return DB::transaction(function () use ($invoice) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (! $invoice->isDraft()) {
                throw new BusinessRuleException('Cette facture est déjà émise.');
            }
            $invoice->load(['lines.product', 'warehouse', 'customer', 'supplier']);
            $partner = $invoice->partner();

            if ($partner && ! $partner->is_active) {
                throw new BusinessRuleException('Ce '.($invoice->kind->isPurchase() ? 'fournisseur' : 'client').' est désactivé.');
            }

            $number = $this->sequences->next($invoice->company_id, $invoice->kind->sequence(), $invoice->issued_on);
            $stockMoved = false;
            if (! $invoice->kind->isPurchase() && ! $invoice->sale_id && $invoice->warehouse) {
                foreach ($invoice->lines as $line) {
                    if ($line->product?->track_stock) {
                        $this->stock->record($line->product, $invoice->warehouse, StockMovementType::Out, (float) $line->quantity,
                            (float) $line->product->purchase_price, $number, "Facture {$partner?->name}", $invoice);
                        $stockMoved = true;
                    }
                }
            }

            $invoice->update([
                'number' => $number,
                'status' => InvoiceStatus::Issued,
                'issued_at' => now(),
                'due_on' => $invoice->due_on ?? $invoice->issued_on->copy()->addDays((int) ($partner?->payment_terms ?? 0)),
                'stock_moved' => $stockMoved,
            ]);

            $this->posting->invoice($invoice);

            return $invoice;
        });
    }
}
