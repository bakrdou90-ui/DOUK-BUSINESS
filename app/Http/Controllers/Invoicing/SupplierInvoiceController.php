<?php

namespace App\Http\Controllers\Invoicing;

use App\Enums\InvoiceKind;

/**
 * Factures fournisseurs (/purchases/invoices) : saisie des factures reçues.
 */
class SupplierInvoiceController extends InvoiceDocumentController
{
    protected function kind(): InvoiceKind
    {
        return InvoiceKind::Supplier;
    }

    protected function kinds(): array
    {
        return [InvoiceKind::Supplier];
    }
}
