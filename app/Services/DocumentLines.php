<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

/**
 * Écriture des lignes d'un document commercial (devis, commande, commande fournisseur, facture)
 * et mise à jour de ses totaux. Le document doit avoir une relation lines() et les colonnes
 * subtotal / tax_total / total ; chaque ligne les colonnes standard (quantity, unit_price, discount_rate…).
 */
class DocumentLines
{
    public function __construct(private readonly SaleCalculator $calculator) {}

    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  array<string, mixed>  $extra  colonnes supplémentaires pour chaque ligne
     */
    public function sync(Model $document, array $lines, bool $replace = true): void
    {
        if ($replace) {
            $document->lines()->delete();
        }

        $products = Product::withTrashed()->whereIn('id', collect($lines)->pluck('product_id')->filter()->unique())->get()->keyBy('id');
        $saved = [];

        foreach (array_values($lines) as $position => $line) {
            $product = ! empty($line['product_id']) ? $products->get($line['product_id']) : null;
            $quantity = (float) $line['quantity'];
            $unitPrice = (float) $line['unit_price'];
            $discount = (float) ($line['discount_rate'] ?? 0);
            $taxRate = (float) ($line['tax_rate'] ?? 0);

            $saved[] = $document->lines()->create([
                'product_id' => $product?->id,
                'position' => $position,
                'description' => trim((string) ($line['description'] ?? '')) ?: (string) $product?->name,
                'unit' => ($line['unit'] ?? null) ?: $product?->unit,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_rate' => $discount,
                'tax_rate' => $taxRate,
                ...$this->calculator->line($quantity, $unitPrice, $discount, $taxRate),
            ]);
        }

        $document->update($this->calculator->totals($saved));
    }

    /**
     * Lignes d'un document source, prêtes à être recopiées dans un autre.
     *
     * @return list<array<string, mixed>>
     */
    public static function copyable(Model $document): array
    {
        return $document->lines->map(fn ($line) => $line->only([
            'product_id', 'description', 'unit', 'quantity', 'unit_price', 'discount_rate', 'tax_rate',
        ]))->values()->all();
    }
}
