<?php

namespace App\Http\Resources;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sale */
class SaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'number' => $this->number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'issued_on' => $this->issued_on->toDateString(),
            'due_on' => $this->due_on?->toDateString(),
            'customer' => $this->whenLoaded('customer', fn () => ['id' => $this->customer->id, 'name' => $this->customer->name]),
            'customer_reference' => $this->customer_reference,
            'subtotal' => (float) $this->subtotal,
            'tax_total' => (float) $this->tax_total,
            'total' => (float) $this->total,
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line) => [
                'product_id' => $line->product_id,
                'description' => $line->description,
                'unit' => $line->unit,
                'quantity' => (float) $line->quantity,
                'unit_price' => (float) $line->unit_price,
                'discount_rate' => (float) $line->discount_rate,
                'tax_rate' => (float) $line->tax_rate,
                'total_ht' => (float) $line->total_ht,
                'delivered_quantity' => (float) $line->delivered_quantity,
            ])),
        ];
    }
}
