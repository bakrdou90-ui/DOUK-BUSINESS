<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Sales\SavePartner;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\PartnerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Customer::class);
        $perPage = max(1, min($request->integer('per_page', 50), 200));

        return CustomerResource::collection(
            Customer::search($request->query('q'))
                ->when(! $request->boolean('include_inactive'), fn ($q) => $q->where('is_active', true))
                ->orderBy('name')
                ->paginate($perPage)
        );
    }

    public function show(Customer $customer): CustomerResource
    {
        $this->authorize('view', $customer);

        return new CustomerResource($customer);
    }

    /** Création d'un client depuis le terrain (application mobile du vendeur). */
    public function store(PartnerRequest $request, SavePartner $action): CustomerResource
    {
        return new CustomerResource($action->create(Customer::class, ['is_active' => true, ...$request->validated()]));
    }
}
