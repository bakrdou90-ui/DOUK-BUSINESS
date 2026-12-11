<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\RecordPayment;
use App\Enums\PaymentKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\PaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\TransactionCategory;
use App\Models\TreasuryAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Trésorerie : comptes et soldes, opérations, encaissement d'un client ou dépense depuis le terrain.
 */
class PaymentController extends Controller
{
    private const RELATIONS = ['account', 'customer', 'supplier', 'employee', 'transferPayment.account', 'allocations.invoice'];

    public function accounts(): JsonResponse
    {
        $this->authorize('viewAny', TreasuryAccount::class);

        return response()->json(['data' => TreasuryAccount::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get()
            ->map(fn (TreasuryAccount $a) => [
                'id' => $a->id, 'name' => $a->name, 'type' => $a->type->value, 'currency' => $a->currency,
                'is_default' => $a->is_default, 'balance' => $a->balance(),
            ])]);
    }

    public function categories(): JsonResponse
    {
        $this->authorize('viewAny', Payment::class);

        return response()->json(['data' => TransactionCategory::where('is_active', true)->orderBy('direction')->orderBy('name')
            ->get(['id', 'name', 'direction'])]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Payment::class);
        $perPage = max(1, min($request->integer('per_page', 50), 200));

        return PaymentResource::collection(
            Payment::with(self::RELATIONS)
                ->when(PaymentKind::tryFrom((string) $request->query('kind')), fn ($q, $kind) => $q->where('kind', $kind))
                ->when($request->integer('account_id'), fn ($q, $id) => $q->where('treasury_account_id', $id))
                ->when($request->integer('customer_id'), fn ($q, $id) => $q->where('customer_id', $id))
                ->latest('paid_on')->latest('id')
                ->paginate($perPage)
        );
    }

    public function show(Payment $payment): PaymentResource
    {
        $this->authorize('view', $payment);

        return new PaymentResource($payment->load(self::RELATIONS));
    }

    /** Encaissement client, paiement fournisseur, recette ou dépense (mêmes règles que l'interface web). */
    public function store(PaymentRequest $request, RecordPayment $action): JsonResponse
    {
        $payment = $action($request->kind(), $request->validated());

        return (new PaymentResource($payment->load(self::RELATIONS)))->response()->setStatusCode(201);
    }
}
