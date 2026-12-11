<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Invoicing\IssueInvoice;
use App\Actions\Invoicing\SaveInvoice;
use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Sale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Factures clients et avoirs : consultation, facturation d'une commande, émission.
 */
class InvoiceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Invoice::class, InvoiceKind::Customer]);
        $perPage = max(1, min($request->integer('per_page', 50), 200));

        return InvoiceResource::collection(
            Invoice::with('customer')->whereIn('kind', [InvoiceKind::Customer, InvoiceKind::CreditNote])
                ->when($request->query('status') === 'overdue', fn ($q) => $q->overdue())
                ->when($request->query('status') === 'open', fn ($q) => $q->open())
                ->when(InvoiceStatus::tryFrom((string) $request->query('status')), fn ($q, $status) => $q->where('status', $status))
                ->when($request->integer('customer_id'), fn ($q, $id) => $q->where('customer_id', $id))
                ->latest('issued_on')->latest('id')
                ->paginate($perPage)
        );
    }

    public function show(Invoice $invoice): InvoiceResource
    {
        abort_if($invoice->kind->isPurchase(), 404);
        $this->authorize('view', $invoice);

        return new InvoiceResource($invoice->load(['customer', 'lines']));
    }

    /** Facture brouillon reprenant les lignes d'une commande. */
    public function fromOrder(Sale $sale, SaveInvoice $action): JsonResponse
    {
        abort_unless($sale->isOrder(), 404);
        $this->authorize('view', $sale);
        $this->authorize('create', [Invoice::class, InvoiceKind::Customer]);

        return (new InvoiceResource($action->fromOrder($sale)->load(['customer', 'lines'])))->response()->setStatusCode(201);
    }

    /** Émet la facture : numéro définitif, échéance, écriture comptable. */
    public function issue(Invoice $invoice, IssueInvoice $action): InvoiceResource
    {
        abort_if($invoice->kind->isPurchase(), 404);
        $this->authorize('update', $invoice);

        return new InvoiceResource($action($invoice)->load(['customer', 'lines']));
    }
}
