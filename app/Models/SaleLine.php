<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ligne d'un devis ou d'une commande. Rattachée à l'entreprise via son document (sales.company_id).
 */
class SaleLine extends Model
{
    protected $attributes = [
        'discount_rate' => 0,
        'tax_rate' => 0,
        'delivered_quantity' => 0,
    ];

    protected $fillable = [
        'product_id', 'position', 'description', 'unit', 'quantity', 'unit_price', 'discount_rate',
        'tax_rate', 'total_ht', 'tax_amount', 'total_ttc', 'delivered_quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_rate' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'total_ht' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_ttc' => 'decimal:2',
            'delivered_quantity' => 'decimal:3',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function remainingQuantity(): float
    {
        return max(0, round((float) $this->quantity - (float) $this->delivered_quantity, 3));
    }
}
