<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'name' => $this->name,
            'type' => $this->type->value,
            'category' => $this->whenLoaded('category', fn () => $this->category?->name),
            'unit' => $this->unit,
            'sale_price' => (float) $this->sale_price,
            'tax_rate' => (float) $this->tax_rate,
            'track_stock' => $this->track_stock,
            'stock_total' => $this->track_stock ? $this->stockTotal() : null,
            'is_low_stock' => $this->isLowStock(),
            'stock' => $this->whenLoaded('stockLevels', fn () => $this->stockLevels->map(fn ($level) => [
                'warehouse_id' => $level->warehouse_id,
                'warehouse' => $level->warehouse->name,
                'quantity' => (float) $level->quantity,
            ])),
        ];
    }
}
