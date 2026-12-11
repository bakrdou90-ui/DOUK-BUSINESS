<?php

namespace App\Http\Controllers\Invoicing;

use App\Actions\Invoicing\SaveInvoice;
use App\Enums\InvoiceKind;
use App\Models\Invoice;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;

/**
 * Factures clients et avoirs (/invoices).
 */
class CustomerInvoiceController extends InvoiceDocumentController
{
    protected function kind(): InvoiceKind
    {
        return InvoiceKind::Customer;
    }

    protected function kinds(): array
    {
        return [InvoiceKind::Customer, InvoiceKind::CreditNote];
    }

    /** Facture d'une commande client (bouton « Facturer » de la commande). */
    public function fromOrder(Sale $sale, SaveInvoice $action): RedirectResponse
    {
        abort_unless($sale->isOrder(), 404);
        $this->authorize('view', $sale);
        $this->authorize('create', [Invoice::class, InvoiceKind::Customer]);
        $invoice = $action->fromOrder($sale);

        return redirect()->route('invoices.show', $invoice)->with('status', "Brouillon de facture créé depuis la commande {$sale->number}. Vérifiez-le puis émettez-le.");
    }
}
