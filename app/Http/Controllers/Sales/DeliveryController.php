<?php

namespace App\Http\Controllers\Sales;

use App\Actions\Sales\DeliverOrder;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Delivery::class);
        $term = trim((string) $request->query('q'));

        $deliveries = Delivery::with(['customer', 'sale', 'warehouse'])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('number', 'like', '%'.$term.'%')
                ->orWhereHas('customer', fn ($c) => $c->withTrashed()->where('name', 'like', '%'.$term.'%'))
                ->orWhereHas('sale', fn ($s) => $s->where('number', 'like', '%'.$term.'%'))))
            ->when($request->query('status') === 'cancelled', fn ($q) => $q->where('status', Delivery::STATUS_CANCELLED))
            ->when($request->query('status') === 'validated', fn ($q) => $q->where('status', Delivery::STATUS_VALIDATED))
            ->latest('delivered_on')->latest('id')
            ->paginate($this->perPage($request))->withQueryString();

        return view('sales.deliveries.index', ['deliveries' => $deliveries]);
    }

    public function show(Delivery $delivery): View
    {
        $this->authorize('view', $delivery);

        return view('sales.deliveries.show', ['delivery' => $delivery->load(['customer', 'sale', 'warehouse', 'user', 'canceller', 'lines'])]);
    }

    public function print(Delivery $delivery): View
    {
        $this->authorize('view', $delivery);

        return view('sales.deliveries.print', ['delivery' => $delivery->load(['customer', 'sale', 'warehouse', 'lines']), 'company' => $delivery->company]);
    }

    public function cancel(Delivery $delivery, DeliverOrder $action): RedirectResponse
    {
        $this->authorize('update', $delivery);
        $action->cancel($delivery);

        return back()->with('status', "Bon de livraison {$delivery->number} annulé : le stock a été remis en place.");
    }
}
