<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Queries\ProductSearch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(Request $request, ProductSearch $search): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Product::class);

        $perPage = max(1, min($request->integer('per_page', 50), 200));

        return ProductResource::collection(
            $search->apply($request->only(['q', 'category', 'filter']))->paginate($perPage)
        );
    }

    public function show(Product $product): ProductResource
    {
        $this->authorize('view', $product);

        return new ProductResource($product->load(['category', 'stockLevels.warehouse']));
    }
}
