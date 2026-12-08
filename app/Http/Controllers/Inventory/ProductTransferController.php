<?php

namespace App\Http\Controllers\Inventory;

use App\Actions\Inventory\ImportProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ProductImportRequest;
use App\Models\Product;
use App\Queries\ProductSearch;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import / export du catalogue (CSV compatible Excel).
 */
class ProductTransferController extends Controller
{
    public function export(Request $request, ProductSearch $search): StreamedResponse
    {
        $this->authorize('viewAny', Product::class);

        $products = $search->apply($request->only(['q', 'category', 'filter']))->lazy(500);

        return Csv::download('produits-'.now()->format('Y-m-d').'.csv', array_values(ImportProducts::COLUMNS) + [11 => 'Stock total', 12 => 'Actif'],
            (function () use ($products) {
                foreach ($products as $p) {
                    yield [
                        $p->sku, $p->name, $p->type->label(), $p->category?->name, $p->unit, $p->barcode,
                        (float) $p->purchase_price, (float) $p->sale_price, (float) $p->tax_rate, (float) $p->min_stock,
                        '', $p->track_stock ? (float) $p->stock_total : '', (bool) $p->is_active,
                    ];
                }
            })());
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('products.import', ['columns' => ImportProducts::COLUMNS]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('create', Product::class);

        return Csv::download('modele-import-produits.csv', array_values(ImportProducts::COLUMNS), [
            ['RIZ-25', 'Riz parfumé 25 kg', 'Produit', 'Alimentation', 'sac', '6001234567890', 12500.0, 15000.0, 18.0, 10.0, 40.0],
            ['', 'Livraison à domicile', 'Service', 'Services', 'course', '', 0.0, 2000.0, 0.0, 0.0, ''],
        ]);
    }

    public function store(ProductImportRequest $request, ImportProducts $action): RedirectResponse
    {
        $report = $action->handle($request->file('file')->getRealPath());

        if ($report['errors'] !== []) {
            return back()->with('import_errors', $report['errors'])->with('error', 'Aucun produit importé : corrigez les lignes ci-dessous puis réessayez.');
        }

        return redirect()->route('products.index')->with('status', "Import terminé : {$report['created']} produit(s) créé(s), {$report['updated']} mis à jour.");
    }
}
