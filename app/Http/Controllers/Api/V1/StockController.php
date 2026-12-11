<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockMovementRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Stock : dépôts, historique des mouvements, saisie d'une entrée / sortie / inventaire (magasinier mobile).
 */
class StockController extends Controller
{
    public function warehouses(): JsonResponse
    {
        $this->authorize('viewAny', Warehouse::class);

        return response()->json(['data' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')
            ->get(['id', 'name', 'code', 'is_default'])]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', StockMovement::class);
        $perPage = max(1, min($request->integer('per_page', 50), 200));

        return StockMovementResource::collection(
            StockMovement::with(['product', 'warehouse'])
                ->when($request->integer('product_id'), fn ($q, $id) => $q->where('product_id', $id))
                ->when($request->integer('warehouse_id'), fn ($q, $id) => $q->where('warehouse_id', $id))
                ->latest('created_at')->latest('id')
                ->paginate($perPage)
        );
    }

    public function store(StockMovementRequest $request, StockService $stock): JsonResponse
    {
        $movement = $stock->record(
            Product::findOrFail($request->product_id),
            Warehouse::findOrFail($request->warehouse_id),
            StockMovementType::from($request->type),
            (float) $request->quantity,
            $request->filled('unit_cost') ? (float) $request->unit_cost : null,
            $request->reference,
            $request->note,
        );

        return (new StockMovementResource($movement->load(['product', 'warehouse'])))->response()->setStatusCode(201);
    }
}
