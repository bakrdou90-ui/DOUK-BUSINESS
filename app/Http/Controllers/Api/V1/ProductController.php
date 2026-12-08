<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('products.view');

        $products = Product::query()
            ->withStockTotal()
            ->where('is_active', true)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', $request->string('q')));
            })
            ->orderBy('name')
            ->paginate(min($request->integer('per_page', 50), 200));

        return response()->json([
            'data' => $products->getCollection()->map(fn (Product $p) => $this->payload($p)),
            'meta' => ['current_page' => $products->currentPage(), 'last_page' => $products->lastPage(), 'total' => $products->total()],
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        Gate::authorize('products.view');
        $product->load('stockLevels.warehouse');

        return response()->json(['data' => $this->payload($product) + [
            'stock' => $product->stockLevels->map(fn ($l) => ['warehouse_id' => $l->warehouse_id, 'warehouse' => $l->warehouse->name, 'quantity' => (float) $l->quantity]),
        ]]);
    }

    private function payload(Product $p): array
    {
        return [
            'id' => $p->id,
            'sku' => $p->sku,
            'barcode' => $p->barcode,
            'name' => $p->name,
            'type' => $p->type->value,
            'unit' => $p->unit,
            'sale_price' => (float) $p->sale_price,
            'tax_rate' => (float) $p->tax_rate,
            'track_stock' => $p->track_stock,
            'stock_total' => $p->track_stock ? $p->stockTotal() : null,
        ];
    }
}
