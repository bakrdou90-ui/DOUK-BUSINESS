<?php

namespace App\Actions\Inventory;

use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;

class SaveProduct
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * @param  array<string, mixed>  $data  données validées
     */
    public function create(array $data, float $initialStock = 0): Product
    {
        return DB::transaction(function () use ($data, $initialStock) {
            $product = Product::create($this->normalize($data));

            if ($initialStock > 0 && $product->track_stock) {
                $warehouse = Warehouse::where('is_default', true)->firstOrFail();
                $this->stock->record($product, $warehouse, StockMovementType::In, $initialStock, (float) $product->purchase_price, null, 'Stock initial');
            }

            return $product;
        });
    }

    public function update(Product $product, array $data): Product
    {
        $data = $this->normalize($data);
        $data['sku'] = ($data['sku'] ?? null) ?: $product->sku;

        if ($product->track_stock && ! $data['track_stock'] && $product->stockTotal() != 0) {
            throw new BusinessRuleException('Le suivi du stock ne peut être arrêté que si le stock est à zéro.', 'track_stock');
        }

        $product->update($data);

        return $product;
    }

    public function archive(Product $product): void
    {
        if ($product->stockTotal() != 0) {
            throw new BusinessRuleException('Ce produit a encore du stock. Faites un inventaire à zéro ou désactivez-le.');
        }

        $product->delete();
    }

    private function normalize(array $data): array
    {
        $data['track_stock'] = (bool) ($data['track_stock'] ?? false) && ($data['type'] ?? null) !== ProductType::Service->value;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
