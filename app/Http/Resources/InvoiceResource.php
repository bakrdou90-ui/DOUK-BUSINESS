<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'number' => $this->number,
            'status' => $this->status->value,
            'status_label' => $this->statusLabel(),
            'issued_on' => $this->issued_on?->toDateString(),
            'due_on' => $this->due_on?->toDateString(),
            'is_overdue' => $this->isOverdue(),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? ['id' => $this->customer->id, 'name' => $this->customer->name] : null),
            'sale_id' => $this->sale_id,
            'subtotal' => (float) $this->subtotal,
            'tax_total' => (float) $this->tax_total,
            'total' => (float) $this->total,
            'amount_paid' => (float) $this->amount_paid,
            'balance' => $this->balance(),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line) => [
                'product_id' => $line->product_id, 'description' => $line->description, 'unit' => $line->unit,
                'quantity' => (float) $line->quantity, 'unit_price' => (float) $line->unit_price, 'discount_rate' => (float) $line->discount_rate,
                'tax_rate' => (float) $line->tax_rate, 'total_ht' => (float) $line->total_ht, 'total_ttc' => (float) $line->total_ttc,
            ])),
        ];
    }
}
