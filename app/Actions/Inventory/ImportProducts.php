<?php

namespace App\Actions\Inventory;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Support\Csv;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Import de produits depuis un fichier CSV/Excel.
 * Tout ou rien : si une seule ligne est invalide, rien n'est importé et le rapport liste les erreurs par ligne.
 * Mise à jour si la référence existe déjà, création sinon (le stock initial ne s'applique qu'aux créations).
 */
class ImportProducts
{
    public const COLUMNS = [
        'reference' => 'Référence', 'designation' => 'Désignation', 'type' => 'Type', 'categorie' => 'Catégorie',
        'unite' => 'Unité', 'code_barres' => 'Code-barres', 'prix_d_achat' => 'Prix d\'achat', 'prix_de_vente' => 'Prix de vente',
        'tva' => 'TVA', 'seuil_d_alerte' => 'Seuil d\'alerte', 'stock_initial' => 'Stock initial',
    ];

    public function __construct(private readonly SaveProduct $saveProduct) {}

    /**
     * @return array{created: int, updated: int, errors: array<int, list<string>>}
     */
    public function handle(string $path): array
    {
        $rows = Csv::read($path);

        if ($rows === []) {
            return ['created' => 0, 'updated' => 0, 'errors' => [1 => ['Le fichier est vide.']]];
        }
        if (! array_key_exists('designation', $rows[0])) {
            return ['created' => 0, 'updated' => 0, 'errors' => [1 => ['Colonne « Désignation » introuvable. Utilisez le modèle de fichier.']]];
        }

        $prepared = [];
        $errors = [];
        $seenSkus = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2; // ligne 1 = en-têtes
            $data = $this->map($row);
            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'sku' => ['nullable', 'string', 'max:50'],
                'type' => ['required', Rule::enum(ProductType::class)],
                'unit' => ['required', 'string', 'max:20'],
                'barcode' => ['nullable', 'string', 'max:64'],
                'purchase_price' => ['numeric', 'min:0'],
                'sale_price' => ['numeric', 'min:0'],
                'tax_rate' => ['numeric', 'min:0', 'max:100'],
                'min_stock' => ['numeric', 'min:0'],
                'initial_stock' => ['numeric', 'min:0'],
                'category' => ['nullable', 'string', 'max:120'],
            ], [], [
                'name' => 'désignation', 'sale_price' => 'prix de vente', 'purchase_price' => 'prix d\'achat',
                'tax_rate' => 'TVA', 'min_stock' => 'seuil d\'alerte', 'initial_stock' => 'stock initial', 'unit' => 'unité',
            ]);

            if ($validator->fails()) {
                $errors[$line] = $validator->errors()->all();

                continue;
            }
            if ($data['sku'] && isset($seenSkus[$data['sku']])) {
                $errors[$line] = ["Référence {$data['sku']} déjà présente à la ligne {$seenSkus[$data['sku']]} du fichier."];

                continue;
            }
            if ($data['sku']) {
                $seenSkus[$data['sku']] = $line;
            }
            $prepared[] = $data;
        }

        if ($errors !== []) {
            return ['created' => 0, 'updated' => 0, 'errors' => $errors];
        }

        return DB::transaction(function () use ($prepared) {
            $created = $updated = 0;
            $categories = Category::pluck('id', 'name');

            foreach ($prepared as $data) {
                if ($data['category'] && ! isset($categories[$data['category']])) {
                    $categories[$data['category']] = Category::create(['name' => $data['category']])->id;
                }

                $attributes = [
                    'name' => $data['name'], 'type' => $data['type'], 'unit' => $data['unit'], 'barcode' => $data['barcode'],
                    'purchase_price' => $data['purchase_price'], 'sale_price' => $data['sale_price'], 'tax_rate' => $data['tax_rate'],
                    'min_stock' => $data['min_stock'], 'category_id' => $data['category'] ? $categories[$data['category']] : null,
                    'track_stock' => true, 'is_active' => true, 'sku' => $data['sku'],
                ];

                $existing = $data['sku'] ? Product::withTrashed()->where('sku', $data['sku'])->first() : null;

                if ($existing) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }
                    $attributes['track_stock'] = $existing->track_stock;
                    $this->saveProduct->update($existing, $attributes);
                    $updated++;
                } else {
                    $this->saveProduct->create($attributes, (float) $data['initial_stock']);
                    $created++;
                }
            }

            return ['created' => $created, 'updated' => $updated, 'errors' => []];
        });
    }

    private function map(array $row): array
    {
        $number = fn (?string $value) => ($value === null || trim($value) === '')
            ? 0
            : str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim($value));

        $type = mb_strtolower(trim($row['type'] ?? ''));

        return [
            'sku' => strtoupper(trim($row['reference'] ?? '')) ?: null,
            'name' => trim($row['designation'] ?? ''),
            'type' => in_array($type, ['service', 'services'], true) ? 'service' : 'product',
            'category' => trim($row['categorie'] ?? '') ?: null,
            'unit' => trim($row['unite'] ?? '') ?: 'unité',
            'barcode' => trim($row['code_barres'] ?? '') ?: null,
            'purchase_price' => $number($row['prix_d_achat'] ?? null),
            'sale_price' => $number($row['prix_de_vente'] ?? null),
            'tax_rate' => $number($row['tva'] ?? null),
            'min_stock' => $number($row['seuil_d_alerte'] ?? null),
            'initial_stock' => $number($row['stock_initial'] ?? null),
        ];
    }
}
