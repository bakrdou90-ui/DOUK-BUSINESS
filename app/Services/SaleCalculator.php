<?php

namespace App\Services;

/**
 * Calcul des montants d'un document de vente (le serveur recalcule toujours, sans se fier au navigateur).
 *
 * Ligne : HT = quantité × prix unitaire × (1 − remise %) ; TVA = HT × taux ; TTC = HT + TVA (arrondis au centime).
 * Document : somme des lignes.
 */
class SaleCalculator
{
    /**
     * @return array{total_ht: float, tax_amount: float, total_ttc: float}
     */
    public function line(float $quantity, float $unitPrice, float $discountRate = 0, float $taxRate = 0): array
    {
        $ht = round($quantity * $unitPrice * (1 - $discountRate / 100), 2);
        $tax = round($ht * $taxRate / 100, 2);

        return ['total_ht' => $ht, 'tax_amount' => $tax, 'total_ttc' => round($ht + $tax, 2)];
    }

    /**
     * @param  iterable<array{total_ht: float|string, tax_amount: float|string}|object>  $lines
     * @return array{subtotal: float, tax_total: float, total: float}
     */
    public function totals(iterable $lines): array
    {
        $subtotal = 0.0;
        $tax = 0.0;
        foreach ($lines as $line) {
            $subtotal += (float) data_get($line, 'total_ht');
            $tax += (float) data_get($line, 'tax_amount');
        }

        return ['subtotal' => round($subtotal, 2), 'tax_total' => round($tax, 2), 'total' => round($subtotal + $tax, 2)];
    }
}
