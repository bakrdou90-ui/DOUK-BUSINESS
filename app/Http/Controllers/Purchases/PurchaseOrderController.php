<?php

namespace App\Http\Controllers\Purchases;

use App\Actions\Invoicing\SaveInvoice;
use App\Actions\Purchases\ReceivePurchaseOrder;
use App\Actions\Purchases\SavePurchaseOrder;
use App\Enums\InvoiceKind;
use App\Enums\PurchaseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchases\PurchaseOrderRequest;
use App\Http\Requests\Purchases\ReceiptRequest;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Receipt;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\Csv;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseOrderController extends Controller
{
    private function query(Request $request): Builder
    {
        $term = trim((string) $request->query('q'));
        $status = PurchaseStatus::tryFrom((string) $request->query('status'));

        return PurchaseOrder::with('supplier')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('number', 'like', '%'.$term.'%')
                ->orWhere('supplier_reference', 'like', '%'.$term.'%')
                ->orWhereHas('supplier', fn ($s) => $s->withTrashed()->where('name', 'like', '%'.$term.'%'))))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->query('supplier'), fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('ordered_on', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('ordered_on', '<=', $d))
            ->latest('ordered_on')->latest('id');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PurchaseOrder::class);
        $query = $this->query($request);

        return view('purchases.orders.index', [
            'orders' => (clone $query)->paginate($this->perPage($request))->withQueryString(),
            'sum' => (float) (clone $query)->where('status', '!=', PurchaseStatus::Cancelled)->reorder()->sum('total'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', PurchaseOrder::class);
        $orders = $this->query($request)->lazy(500);

        return Csv::download('commandes-fournisseurs-'.now()->format('Y-m-d').'.csv',
            ['Numéro', 'Date', 'Fournisseur', 'Référence fournisseur', 'Statut', 'Total HT', 'TVA', 'Total TTC'],
            (function () use ($orders) {
                foreach ($orders as $o) {
                    yield [$o->number, $o->ordered_on->format('d/m/Y'), $o->supplier->name, $o->supplier_reference,
                        $o->status->label(), (float) $o->subtotal, (float) $o->tax_total, (float) $o->total];
                }
            })());
    }

    public function create(Request $request): View
    {
        $this->authorize('create', PurchaseOrder::class);

        return $this->form(new PurchaseOrder([
            'ordered_on' => now(Format::timezone())->toDateString(),
            'supplier_id' => $request->integer('supplier') ?: null,
            'warehouse_id' => Warehouse::where('is_default', true)->value('id'),
        ]));
    }

    public function store(PurchaseOrderRequest $request, SavePurchaseOrder $action): RedirectResponse
    {
        $order = $action->create($request->validated());

        return redirect()->route('purchases.orders.show', $order)->with('status', "Commande fournisseur {$order->number} enregistrée en brouillon.");
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $this->authorize('view', $purchaseOrder);

        return view('purchases.orders.show', [
            'order' => $purchaseOrder->load(['supplier', 'warehouse', 'user', 'lines.product', 'receipts.warehouse', 'invoices']),
        ]);
    }

    public function edit(PurchaseOrder $purchaseOrder): View|RedirectResponse
    {
        $this->authorize('update', $purchaseOrder);

        if (! $purchaseOrder->isEditable()) {
            return redirect()->route('purchases.orders.show', $purchaseOrder)->with('error', 'Cette commande ne peut plus être modifiée.');
        }

        return $this->form($purchaseOrder->load('lines'));
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchaseOrder, SavePurchaseOrder $action): RedirectResponse
    {
        $action->update($purchaseOrder, $request->validated());

        return redirect()->route('purchases.orders.show', $purchaseOrder)->with('status', 'Commande mise à jour.');
    }

    public function print(PurchaseOrder $purchaseOrder): View
    {
        $this->authorize('view', $purchaseOrder);

        return view('purchases.orders.print', ['order' => $purchaseOrder->load(['supplier', 'lines', 'user', 'warehouse']), 'company' => $purchaseOrder->company]);
    }

    public function confirm(PurchaseOrder $purchaseOrder, SavePurchaseOrder $action): RedirectResponse
    {
        $this->authorize('update', $purchaseOrder);
        $action->confirm($purchaseOrder);

        return back()->with('status', "Commande {$purchaseOrder->number} confirmée : elle peut être réceptionnée.");
    }

    public function cancel(PurchaseOrder $purchaseOrder, SavePurchaseOrder $action): RedirectResponse
    {
        $this->authorize('update', $purchaseOrder);
        $action->cancel($purchaseOrder);

        return back()->with('status', "Commande {$purchaseOrder->number} annulée.");
    }

    public function duplicate(PurchaseOrder $purchaseOrder, SavePurchaseOrder $action): RedirectResponse
    {
        $this->authorize('view', $purchaseOrder);
        $this->authorize('create', PurchaseOrder::class);
        $copy = $action->copy($purchaseOrder);

        return redirect()->route('purchases.orders.edit', $copy)->with('status', "Copie créée : {$copy->number}.");
    }

    public function receiveForm(PurchaseOrder $purchaseOrder): View|RedirectResponse
    {
        $this->authorize('update', $purchaseOrder);
        $this->authorize('create', Receipt::class);

        if (! $purchaseOrder->canBeReceived()) {
            return redirect()->route('purchases.orders.show', $purchaseOrder)->with('error', 'Cette commande doit être confirmée et non entièrement reçue.');
        }

        return view('purchases.orders.receive', [
            'order' => $purchaseOrder->load(['supplier', 'lines.product']),
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->pluck('name', 'id'),
            'defaultWarehouse' => $purchaseOrder->warehouse_id ?? Warehouse::where('is_default', true)->value('id'),
            'today' => now(Format::timezone())->toDateString(),
        ]);
    }

    public function receive(ReceiptRequest $request, PurchaseOrder $purchaseOrder, ReceivePurchaseOrder $action): RedirectResponse
    {
        $receipt = $action->receive(
            $purchaseOrder,
            Warehouse::findOrFail($request->validated('warehouse_id')),
            $request->validated('quantities'),
            $request->safe()->only(['received_on', 'delivery_note', 'notes']),
        );

        return redirect()->route('purchases.receipts.show', $receipt)->with('status', "Bon de réception {$receipt->number} enregistré : le stock a été mis à jour.");
    }

    public function invoice(PurchaseOrder $purchaseOrder, SaveInvoice $action): RedirectResponse
    {
        $this->authorize('view', $purchaseOrder);
        $this->authorize('create', [Invoice::class, InvoiceKind::Supplier]);
        $invoice = $action->fromPurchaseOrder($purchaseOrder);

        return redirect()->route('supplier-invoices.edit', $invoice)->with('status', 'Facture fournisseur préparée : saisissez le numéro de facture du fournisseur puis enregistrez.');
    }

    private function form(PurchaseOrder $order): View
    {
        return view('purchases.orders.form', [
            'order' => $order,
            'suppliers' => Supplier::where('is_active', true)
                ->when($order->supplier_id, fn ($q) => $q->orWhere('id', $order->supplier_id))
                ->orderBy('name')->get(['id', 'code', 'name']),
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->pluck('name', 'id'),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'unit', 'purchase_price', 'tax_rate', 'track_stock']),
        ]);
    }
}
