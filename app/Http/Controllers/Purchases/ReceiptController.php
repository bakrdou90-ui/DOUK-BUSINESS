<?php

namespace App\Http\Controllers\Purchases;

use App\Actions\Purchases\ReceivePurchaseOrder;
use App\Http\Controllers\Controller;
use App\Models\Receipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Receipt::class);
        $term = trim((string) $request->query('q'));

        $receipts = Receipt::with(['supplier', 'purchaseOrder', 'warehouse'])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('number', 'like', '%'.$term.'%')
                ->orWhere('delivery_note', 'like', '%'.$term.'%')
                ->orWhereHas('supplier', fn ($s) => $s->withTrashed()->where('name', 'like', '%'.$term.'%'))
                ->orWhereHas('purchaseOrder', fn ($o) => $o->where('number', 'like', '%'.$term.'%'))))
            ->when(in_array($request->query('status'), [Receipt::STATUS_VALIDATED, Receipt::STATUS_CANCELLED], true),
                fn ($q) => $q->where('status', $request->query('status')))
            ->latest('received_on')->latest('id')
            ->paginate($this->perPage($request))->withQueryString();

        return view('purchases.receipts.index', ['receipts' => $receipts]);
    }

    public function show(Receipt $receipt): View
    {
        $this->authorize('view', $receipt);

        return view('purchases.receipts.show', ['receipt' => $receipt->load(['supplier', 'purchaseOrder', 'warehouse', 'user', 'canceller', 'lines'])]);
    }

    public function print(Receipt $receipt): View
    {
        $this->authorize('view', $receipt);

        return view('purchases.receipts.print', ['receipt' => $receipt->load(['supplier', 'purchaseOrder', 'warehouse', 'lines']), 'company' => $receipt->company]);
    }

    public function cancel(Receipt $receipt, ReceivePurchaseOrder $action): RedirectResponse
    {
        $this->authorize('update', $receipt);
        $action->cancel($receipt);

        return back()->with('status', "Bon de réception {$receipt->number} annulé : le stock a été corrigé.");
    }
}
