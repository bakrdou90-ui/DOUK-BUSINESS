<?php

namespace App\Services;

use App\Enums\SequenceType;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Toutes les variations de stock passent par ce service :
 * verrouillage de la ligne de stock, contrôle du stock négatif, historique.
 * Les modules ventes et achats l'utiliseront (paramètre $source).
 */
class StockService
{
    /**
     * @param  float  $quantity  Entrée/sortie : quantité positive. Inventaire : quantité comptée.
     */
    public function record(
        Product $product,
        Warehouse $warehouse,
        StockMovementType $type,
        float $quantity,
        ?float $unitCost = null,
        ?string $reference = null,
        ?string $note = null,
        ?Model $source = null,
    ): StockMovement {
        $this->assertSameCompany($product, $warehouse);

        if (! $product->track_stock) {
            throw ValidationException::withMessages(['product_id' => 'Ce produit n\'est pas suivi en stock.']);
        }
        if ($type !== StockMovementType::Adjustment && $quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'La quantité doit être supérieure à zéro.']);
        }
        if ($type === StockMovementType::Adjustment && $quantity < 0) {
            throw ValidationException::withMessages(['quantity' => 'La quantité comptée ne peut pas être négative.']);
        }

        return DB::transaction(function () use ($product, $warehouse, $type, $quantity, $unitCost, $reference, $note, $source) {
            $level = $this->lockLevel($product, $warehouse);
            $current = (float) $level->quantity;

            $delta = match ($type) {
                StockMovementType::In, StockMovementType::TransferIn => $quantity,
                StockMovementType::Out, StockMovementType::TransferOut => -$quantity,
                StockMovementType::Adjustment => $quantity - $current,
            };

            $newQuantity = round($current + $delta, 3);

            if ($newQuantity < 0 && ! config('douk.allow_negative_stock')) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf('Stock insuffisant dans « %s » : disponible %s %s.', $warehouse->name, rtrim(rtrim(number_format($current, 3, ',', ' '), '0'), ','), $product->unit),
                ]);
            }

            $level->quantity = $newQuantity;
            $level->save();

            return StockMovement::create([
                'company_id' => $product->company_id,
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'user_id' => auth()->id(),
                'type' => $type,
                'quantity' => $delta,
                'balance_after' => $newQuantity,
                'unit_cost' => $unitCost,
                'reference' => $reference,
                'note' => $note,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
            ]);
        });
    }

    /**
     * Transfert entre deux dépôts (deux mouvements dans une même transaction).
     *
     * @return array{0: StockMovement, 1: StockMovement}
     */
    public function __construct(private readonly SequenceService $sequences) {}

    public function transfer(Product $product, Warehouse $from, Warehouse $to, float $quantity, ?string $note = null): array
    {
        if ($from->is($to)) {
            throw ValidationException::withMessages(['to_warehouse_id' => 'Les dépôts de départ et d\'arrivée doivent être différents.']);
        }

        return DB::transaction(function () use ($product, $from, $to, $quantity, $note) {
            $reference = $this->sequences->next($product->company_id, SequenceType::StockTransfer);

            return [
                $this->record($product, $from, StockMovementType::TransferOut, $quantity, null, $reference, $note ?: "Vers {$to->name}"),
                $this->record($product, $to, StockMovementType::TransferIn, $quantity, null, $reference, $note ?: "Depuis {$from->name}"),
            ];
        });
    }

    public function quantity(Product $product, Warehouse $warehouse): float
    {
        return (float) StockLevel::withoutGlobalScope('company')
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->value('quantity');
    }

    private function lockLevel(Product $product, Warehouse $warehouse): StockLevel
    {
        $level = StockLevel::withoutGlobalScope('company')
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->lockForUpdate()
            ->first();

        return $level ?? StockLevel::create([
            'company_id' => $product->company_id,
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 0,
        ]);
    }

    private function assertSameCompany(Product $product, Warehouse $warehouse): void
    {
        if ($product->company_id !== $warehouse->company_id) {
            throw ValidationException::withMessages(['warehouse_id' => 'Le dépôt n\'appartient pas à la même entreprise que le produit.']);
        }
    }
}
