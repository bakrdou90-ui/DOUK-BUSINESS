<?php

namespace App\Http\Controllers\Sales;

use App\Actions\Sales\ChangeSaleStatus;
use App\Actions\Sales\DeliverOrder;
use App\Enums\SaleType;
use App\Http\Requests\Sales\DeliveryRequest;
use App\Models\Delivery;
use App\Models\Sale;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends SaleDocumentController
{
    protected function type(): SaleType
    {
        return SaleType::Order;
    }

    public function confirm(Sale $sale, ChangeSaleStatus $action): RedirectResponse
    {
        $this->ensureType($sale);
        $this->authorize('update', $sale);
        $action->confirm($sale);

        return back()->with('status', "Commande {$sale->number} confirmée : elle peut être livrée.");
    }

    public function deliverForm(Sale $sale): View|RedirectResponse
    {
        $this->ensureType($sale);
        $this->authorize('update', $sale);
        $this->authorize('create', Delivery::class);

        if (! $sale->canBeDelivered()) {
            return redirect()->route('sales.orders.show', $sale)->with('error', 'Cette commande doit être confirmée et non entièrement livrée.');
        }

        $sale->load(['customer', 'lines.product']);
        $productIds = $sale->lines->pluck('product_id')->filter()->unique();

        // Stock disponible par produit et par dépôt (affiché à côté des quantités).
        $stock = StockLevel::whereIn('product_id', $productIds)->get(['product_id', 'warehouse_id', 'quantity'])
            ->groupBy('product_id')
            ->map(fn ($levels) => $levels->mapWithKeys(fn ($l) => [$l->warehouse_id => (float) $l->quantity]));

        return view('sales.deliver', [
            'sale' => $sale,
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->pluck('name', 'id'),
            'defaultWarehouse' => $sale->warehouse_id ?? Warehouse::where('is_default', true)->value('id'),
            'stock' => $stock,
            'today' => now(Format::timezone())->toDateString(),
        ]);
    }

    public function deliver(DeliveryRequest $request, Sale $sale, DeliverOrder $action): RedirectResponse
    {
        $this->ensureType($sale);
        $delivery = $action->deliver(
            $sale,
            Warehouse::findOrFail($request->validated('warehouse_id')),
            $request->validated('quantities'),
            $request->safe()->only(['delivered_on', 'carrier', 'notes']),
        );

        return redirect()->route('sales.deliveries.show', $delivery)->with('status', "Bon de livraison {$delivery->number} enregistré : le stock a été mis à jour.");
    }
}
