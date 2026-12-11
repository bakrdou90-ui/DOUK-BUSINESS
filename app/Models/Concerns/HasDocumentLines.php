<?php

namespace App\Models\Concerns;

/**
 * Colonnes communes aux lignes de documents commerciaux (commande, facture…).
 */
trait HasDocumentLines
{
    public static function lineCasts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_rate' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'total_ht' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_ttc' => 'decimal:2',
        ];
    }

    public static function lineFillable(): array
    {
        return ['product_id', 'position', 'description', 'unit', 'quantity', 'unit_price', 'discount_rate',
            'tax_rate', 'total_ht', 'tax_amount', 'total_ttc'];
    }

    /** Prix unitaire HT après remise (coût d'achat réel d'une ligne). */
    public function netUnitPrice(): float
    {
        return round((float) $this->unit_price * (1 - (float) $this->discount_rate / 100), 2);
    }
}
