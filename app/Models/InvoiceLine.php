<?php

namespace App\Models;

use App\Models\Concerns\HasDocumentLines;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    use HasDocumentLines;

    protected $attributes = ['discount_rate' => 0, 'tax_rate' => 0];

    public function getFillable(): array
    {
        return static::lineFillable();
    }

    protected function casts(): array
    {
        return static::lineCasts();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
