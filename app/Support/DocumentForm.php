<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Aides pour les formulaires de documents à lignes (valeurs initiales de l'éditeur).
 */
class DocumentForm
{
    /** @return list<array<string, mixed>> */
    public static function rows(Model $document): array
    {
        $rows = old('lines', $document->exists
            ? $document->lines->map(fn ($l) => $l->only(['product_id', 'description', 'unit', 'quantity', 'unit_price', 'discount_rate', 'tax_rate']))->all()
            : []);

        return array_values($rows) ?: [[]];
    }

    /** Devises sans centimes : les totaux en direct s'affichent sans décimales. */
    public static function decimals(string $currency): int
    {
        return in_array($currency, ['XOF', 'XAF', 'GNF', 'JPY'], true) ? 0 : 2;
    }
}
