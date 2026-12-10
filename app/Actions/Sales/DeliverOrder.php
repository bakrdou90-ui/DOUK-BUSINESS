<?php

namespace App\Actions\Sales;

use App\Enums\SequenceType;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Delivery;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\Warehouse;
use App\Services\SequenceService;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Livraison (totale ou partielle) d'une commande client : crée le bon de livraison
 * et sort le stock du dépôt choisi. Annulation : remise en stock par mouvement inverse.
 */
class DeliverOrder
{
    public function __construct(
        private readonly StockService $stock,
        private readonly SequenceService $sequences,
        private readonly ChangeSaleStatus $status,
    ) {}

    /**
     * @param  array<int|string, float|int|string|null>  $quantities  sale_line_id => quantité à livrer
     * @param  array{delivered_on: string, carrier?: ?string, notes?: ?string}  $data
     */
    public function deliver(Sale $order, Warehouse $warehouse, array $quantities, array $data): Delivery
    {
        if (! $order->canBeDelivered()) {
            throw new BusinessRuleException("Cette commande ({$order->status->label()}) ne peut pas être livrée.");
        }
        if (! $warehouse->is_active) {
            throw new BusinessRuleException('Ce dépôt est désactivé.', 'warehouse_id');
        }

        $order->loadMissing('customer');

        return DB::transaction(function () use ($order, $warehouse, $quantities, $data) {
            /** @var Collection<int, SaleLine> $lines */
            $lines = $order->lines()->lockForUpdate()->with('product')->get()->keyBy('id');

            $toDeliver = [];
            foreach ($quantities as $lineId => $quantity) {
                $quantity = round((float) $quantity, 3);
                if ($quantity <= 0) {
                    continue;
                }
                $line = $lines->get((int) $lineId) ?? throw new BusinessRuleException('Ligne de commande inconnue.');
                if ($quantity > $line->remainingQuantity() + 0.0005) {
                    throw new BusinessRuleException(sprintf(
                        '« %s » : %s à livrer au maximum.', $line->description, rtrim(rtrim(number_format($line->remainingQuantity(), 3, ',', ' '), '0'), ',')
                    ), "quantities.{$line->id}");
                }
                $toDeliver[] = [$line, $quantity];
            }

            if ($toDeliver === []) {
                throw new BusinessRuleException('Indiquez au moins une quantité à livrer.');
            }

            $delivery = Delivery::create([
                'number' => $this->sequences->next($order->company_id, SequenceType::Delivery),
                'sale_id' => $order->id,
                'customer_id' => $order->customer_id,
                'warehouse_id' => $warehouse->id,
                'user_id' => auth()->id(),
                'delivered_on' => $data['delivered_on'],
                'carrier' => $data['carrier'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($toDeliver as [$line, $quantity]) {
                $delivery->lines()->create([
                    'sale_line_id' => $line->id,
                    'product_id' => $line->product_id,
                    'description' => $line->description,
                    'unit' => $line->unit,
                    'quantity' => $quantity,
                ]);

                if ($line->product?->track_stock) {
                    $this->stock->record(
                        $line->product, $warehouse, StockMovementType::Out, $quantity,
                        (float) $line->product->purchase_price, $delivery->number,
                        "Livraison {$order->customer->name}", $delivery,
                    );
                }

                $line->increment('delivered_quantity', $quantity);
            }

            $this->status->refreshDeliveryStatus($order);

            return $delivery;
        });
    }

    public function cancel(Delivery $delivery): Delivery
    {
        if ($delivery->isCancelled()) {
            throw new BusinessRuleException('Ce bon de livraison est déjà annulé.');
        }

        return DB::transaction(function () use ($delivery) {
            $delivery->load(['lines.product', 'lines.saleLine', 'warehouse', 'sale']);

            foreach ($delivery->lines as $line) {
                if ($line->product?->track_stock) {
                    $this->stock->record(
                        $line->product, $delivery->warehouse, StockMovementType::In, (float) $line->quantity,
                        (float) $line->product->purchase_price, $delivery->number,
                        "Annulation du bon {$delivery->number}", $delivery,
                    );
                }
                $line->saleLine->decrement('delivered_quantity', (float) $line->quantity);
            }

            $delivery->update([
                'status' => Delivery::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
            ]);

            $this->status->refreshDeliveryStatus($delivery->sale);

            return $delivery;
        });
    }
}
