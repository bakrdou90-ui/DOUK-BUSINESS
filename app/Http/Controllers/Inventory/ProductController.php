<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request): View
    {
        Gate::authorize('products.view');

        $products = Product::query()
            ->with('category')
            ->withStockTotal()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
            ->when($request->input('filter') === 'low', fn ($q) => $q->lowStock())
            ->when($request->input('filter') === 'inactive', fn ($q) => $q->where('is_active', false), fn ($q) => $q->when($request->input('filter') !== 'all', fn ($q2) => $q2->where('is_active', true)))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('products.manage');

        return view('products.form', [
            'product' => new Product(['type' => 'product', 'unit' => 'unité', 'track_stock' => true, 'is_active' => true, 'tax_rate' => 0, 'min_stock' => 0]),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'defaultWarehouse' => Warehouse::where('is_default', true)->first(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request) {
            $data = $request->safe()->except('initial_stock');
            $data['track_stock'] = $request->boolean('track_stock');
            $data['is_active'] = $request->boolean('is_active', true);
            $product = Product::create($data);

            $initial = (float) $request->input('initial_stock', 0);
            $warehouse = Warehouse::where('is_default', true)->first();

            if ($initial > 0 && $product->track_stock && $warehouse) {
                $this->stock->record($product, $warehouse, StockMovementType::In, $initial, (float) $product->purchase_price, null, 'Stock initial');
            }

            return $product;
        });

        return redirect()->route('products.show', $product)->with('status', "Produit « {$product->name} » créé.");
    }

    public function show(Product $product): View
    {
        Gate::authorize('products.view');

        $product->load(['category', 'stockLevels.warehouse']);

        return view('products.show', [
            'product' => $product,
            'movements' => $product->movements()->with(['warehouse', 'user'])->latest('created_at')->latest('id')->limit(15)->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        Gate::authorize('products.manage');

        return view('products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'defaultWarehouse' => null,
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->safe()->except('initial_stock');
        $data['track_stock'] = $request->boolean('track_stock') && $request->input('type') !== 'service';
        $data['is_active'] = $request->boolean('is_active');
        $data['sku'] = $data['sku'] ?: $product->sku;

        $product->update($data);

        return redirect()->route('products.show', $product)->with('status', 'Produit mis à jour.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('products.manage');

        if ($product->stockTotal() != 0) {
            return back()->with('error', 'Ce produit a encore du stock. Faites un inventaire à zéro ou désactivez-le.');
        }

        // Suppression logique : l'historique reste consultable.
        $product->delete();

        return redirect()->route('products.index')->with('status', 'Produit archivé.');
    }
}
