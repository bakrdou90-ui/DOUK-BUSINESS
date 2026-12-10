<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Http\Controllers\Controller;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Consultation des devis et commandes (lecture seule pour l'instant).
 */
class SaleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Sale::class);
        $perPage = max(1, min($request->integer('per_page', 50), 200));

        return SaleResource::collection(
            Sale::with('customer')
                ->when(SaleType::tryFrom((string) $request->query('type')), fn ($q, $type) => $q->ofType($type))
                ->when(SaleStatus::tryFrom((string) $request->query('status')), fn ($q, $status) => $q->where('status', $status))
                ->when($request->integer('customer_id'), fn ($q, $id) => $q->where('customer_id', $id))
                ->latest('issued_on')->latest('id')
                ->paginate($perPage)
        );
    }

    public function show(Sale $sale): SaleResource
    {
        $this->authorize('view', $sale);

        return new SaleResource($sale->load(['customer', 'lines']));
    }
}
