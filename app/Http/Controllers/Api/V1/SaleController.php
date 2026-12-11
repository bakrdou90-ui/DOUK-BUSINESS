<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Sales\ChangeSaleStatus;
use App\Actions\Sales\SaveSale;
use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\SaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Devis et commandes : consultation, saisie depuis le terrain, confirmation et annulation.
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

    /** Crée un devis (type=quote, par défaut) ou une commande (type=order) en brouillon. */
    public function store(SaleRequest $request, SaveSale $action): JsonResponse
    {
        $type = $request->input('type') === SaleType::Order->value ? SaleType::Order : SaleType::Quote;
        $sale = $action->create($type, $request->validated());

        return (new SaleResource($sale->load(['customer', 'lines'])))->response()->setStatusCode(201);
    }

    /** Confirme une commande (contrôle du plafond de crédit du client). */
    public function confirm(Sale $sale, ChangeSaleStatus $action): SaleResource
    {
        abort_unless($sale->isOrder(), 404);
        $this->authorize('update', $sale);

        return new SaleResource($action->confirm($sale)->load(['customer', 'lines']));
    }

    public function cancel(Sale $sale, ChangeSaleStatus $action): SaleResource
    {
        $this->authorize('update', $sale);

        return new SaleResource($action->cancel($sale)->load(['customer', 'lines']));
    }
}
