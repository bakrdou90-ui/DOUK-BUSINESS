<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

/**
 * Règles et normalisation communes aux lignes des documents commerciaux
 * (devis, commandes, commandes fournisseurs, factures). Les lignes vides sont ignorées.
 */
trait ValidatesDocumentLines
{
    protected function lineRules(int $companyId): array
    {
        return [
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.product_id' => ['nullable', Rule::exists('products', 'id')->where('company_id', $companyId)->whereNull('deleted_at')],
            'lines.*.description' => ['required_without:lines.*.product_id', 'nullable', 'string', 'max:255'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'lines.*.discount_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    protected function lineMessages(): array
    {
        return [
            'lines.required' => 'Ajoutez au moins une ligne.',
            'lines.min' => 'Ajoutez au moins une ligne.',
            'lines.*.description.required_without' => 'Choisissez un produit ou saisissez une désignation.',
            'lines.*.quantity.gt' => 'La quantité doit être supérieure à zéro.',
        ];
    }

    protected function lineAttributes(): array
    {
        return [
            'lines.*.quantity' => 'quantité', 'lines.*.unit_price' => 'prix unitaire', 'lines.*.discount_rate' => 'remise',
            'lines.*.tax_rate' => 'TVA', 'lines.*.product_id' => 'produit', 'lines.*.description' => 'désignation',
        ];
    }

    protected function prepareLines(): void
    {
        $number = fn ($value) => $value === null || $value === '' ? null
            : str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim((string) $value));

        $lines = collect($this->input('lines', []))
            ->filter(fn ($line) => is_array($line) && (filled($line['product_id'] ?? null) || filled($line['description'] ?? null)))
            ->map(fn ($line) => [
                ...$line,
                'quantity' => $number($line['quantity'] ?? null),
                'unit_price' => $number($line['unit_price'] ?? null) ?? 0,
                'discount_rate' => $number($line['discount_rate'] ?? null) ?? 0,
                'tax_rate' => $number($line['tax_rate'] ?? null) ?? 0,
            ])
            ->values()
            ->all();

        $this->merge(['lines' => $lines]);
    }
}
