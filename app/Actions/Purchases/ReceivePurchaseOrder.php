<?php

namespace App\Actions\Purchases;

use App\Enums\SequenceType;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\PurchaseOrder;
use App\Models\Receipt;
use App\Models\Warehouse;
use App\Services\SequenceService;
use App\Services\StockService;
use App\Support\Format;
use Illuminate\Support\Facades\DB;

/**
 * Réception (totale ou partielle) d'une commande fournisseur : bon de réception, entrée en stock
 * au coût d'achat net de la ligne, mise à jour du prix d'achat du produit (dernier coût connu).
 * Annulation : sortie de stock inverse (refusée si le stock a déjà été consommé).
 */
class ReceivePurchaseOrder
{
    public function __construct(
        private readonly StockService $stock,
        private readonly SequenceService $sequences,
        private readonly SavePurchaseOrder $orders,
    ) {}

    /**
     * @param  array<int|string, mixed>  $quantities  purchase_order_line_id => quantité reçue
     */
    public function receive(PurchaseOrder $order, Warehouse $warehouse, array $quantities, array $data): Receipt
    {
        if (! $order->canBeReceived()) {
            throw new BusinessRuleException("Cette commande ({$order->status->label()}) ne peut pas être réceptionnée : confirmez-la d'abord.");
        }
        if (! $warehouse->is_active) {
            throw new BusinessRuleException('Ce dépôt est désactivé.', 'warehouse_id');
        }

        return DB::transaction(function () use ($order, $warehouse, $quantities, $data) {
            $lines = $order->lines()->lockForUpdate()->with('product')->get()->keyBy('id');
            $order->loadMissing('supplier');

            $toReceive = [];
            foreach ($quantities as $lineId => $quantity) {
                $quantity = round((float) $quantity, 3);
                if ($quantity <= 0) {
                    continue;
                }
                $line = $lines->get((int) $lineId) ?? throw new BusinessRuleException('Ligne de commande inconnue.');
                if ($quantity > $line->remainingQuantity() + 0.0005) {
                    throw new BusinessRuleException(sprintf('« %s » : %s à recevoir au maximum.', $line->description,
                        Format::quantity($line->remainingQuantity())), "quantities.{$line->id}");
                }
                $toReceive[] = [$line, $quantity];
            }

            if ($toReceive === []) {
                throw new BusinessRuleException('Indiquez au moins une quantité reçue.');
            }

            $receipt = Receipt::create([
                'number' => $this->sequences->next($order->company_id, SequenceType::Receipt),
                'purchase_order_id' => $order->id,
                'supplier_id' => $order->supplier_id,
                'warehouse_id' => $warehouse->id,
                'user_id' => auth()->id(),
                'received_on' => $data['received_on'],
                'delivery_note' => $data['delivery_note'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($toReceive as [$line, $quantity]) {
                $cost = $line->netUnitPrice();
                $receipt->lines()->create([
                    'purchase_order_line_id' => $line->id,
                    'product_id' => $line->product_id,
                    'description' => $line->description,
                    'unit' => $line->unit,
                    'quantity' => $quantity,
                    'unit_cost' => $cost,
                ]);

                if ($line->product?->track_stock) {
                    $this->stock->record($line->product, $warehouse, StockMovementType::In, $quantity, $cost,
                        $receipt->number, "Réception {$order->supplier->name}", $receipt);
                }
                if ($line->product && $cost > 0) {
                    $line->product->update(['purchase_price' => $cost]);
                }

                $line->increment('received_quantity', $quantity);
            }

            $this->orders->refreshReceiptStatus($order);

            return $receipt;
        });
    }

    public function cancel(Receipt $receipt): Receipt
    {
        if ($receipt->isCancelled()) {
            throw new BusinessRuleException('Ce bon de réception est déjà annulé.');
        }

        return DB::transaction(function () use ($receipt) {
            $receipt->load(['lines.product', 'lines.orderLine', 'warehouse', 'purchaseOrder']);

            foreach ($receipt->lines as $line) {
                if ($line->product?->track_stock) {
                    $this->stock->record($line->product, $receipt->warehouse, StockMovementType::Out, (float) $line->quantity,
                        (float) $line->unit_cost, $receipt->number, "Annulation du bon {$receipt->number}", $receipt);
                }
                $line->orderLine->decrement('received_quantity', (float) $line->quantity);
            }

            $receipt->update(['status' => Receipt::STATUS_CANCELLED, 'cancelled_at' => now(), 'cancelled_by' => auth()->id()]);
            $this->orders->refreshReceiptStatus($receipt->purchaseOrder);

            return $receipt;
        });
    }
}
