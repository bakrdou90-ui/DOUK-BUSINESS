<?php

namespace App\Http\Controllers\Inventory;

use App\Actions\Inventory\SaveProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Queries\ProductSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, ProductSearch $search): View
    {
        $this->authorize('viewAny', Product::class);

        return view('products.index', [
            'products' => $search->apply($request->only(['q', 'category', 'filter', 'sort', 'dir']))
                ->paginate($this->perPage($request))->withQueryString(),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('products.form', [
            'product' => new Product,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'defaultWarehouse' => Warehouse::where('is_default', true)->first(),
        ]);
    }

    public function store(ProductRequest $request, SaveProduct $action): RedirectResponse
    {
        $product = $action->create($request->safe()->except('initial_stock'), (float) $request->validated('initial_stock', 0));

        return redirect()->route('products.show', $product)->with('status', "Produit « {$product->name} » créé.");
    }

    public function show(Product $product): View
    {
        $this->authorize('view', $product);

        return view('products.show', [
            'product' => $product->load(['category', 'stockLevels.warehouse']),
            'movements' => $product->movements()->with(['warehouse', 'user'])->latest('created_at')->latest('id')->limit(15)->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'defaultWarehouse' => null,
        ]);
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $action): RedirectResponse
    {
        $action->update($product, $request->safe()->except('initial_stock'));

        return redirect()->route('products.show', $product)->with('status', 'Produit mis à jour.');
    }

    public function destroy(Product $product, SaveProduct $action): RedirectResponse
    {
        $this->authorize('delete', $product);
        $action->archive($product);

        return redirect()->route('products.index')->with('status', 'Produit archivé.');
    }
}
