<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentLines;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderLine extends Model
{
    use HasDocumentLines;

    protected $attributes = ['discount_rate' => 0, 'tax_rate' => 0, 'received_quantity' => 0];

    public function getFillable(): array
    {
        return [...static::lineFillable(), 'received_quantity'];
    }

    protected function casts(): array
    {
        return [...static::lineCasts(), 'received_quantity' => 'decimal:3'];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function remainingQuantity(): float
    {
        return max(0, round((float) $this->quantity - (float) $this->received_quantity, 3));
    }
}
