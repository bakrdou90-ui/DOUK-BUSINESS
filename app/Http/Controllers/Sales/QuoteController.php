<?php

namespace App\Http\Controllers\Sales;

use App\Actions\Sales\ChangeSaleStatus;
use App\Enums\SaleType;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;

class QuoteController extends SaleDocumentController
{
    protected function type(): SaleType
    {
        return SaleType::Quote;
    }

    public function send(Sale $sale, ChangeSaleStatus $action): RedirectResponse
    {
        return $this->transition($sale, fn () => $action->send($sale), 'Devis marqué comme envoyé.');
    }

    public function accept(Sale $sale, ChangeSaleStatus $action): RedirectResponse
    {
        return $this->transition($sale, fn () => $action->accept($sale), 'Devis accepté par le client.');
    }

    public function refuse(Sale $sale, ChangeSaleStatus $action): RedirectResponse
    {
        return $this->transition($sale, fn () => $action->refuse($sale), 'Devis marqué comme refusé.');
    }

    public function convert(Sale $sale, ChangeSaleStatus $action): RedirectResponse
    {
        $this->ensureType($sale);
        $this->authorize('update', $sale);
        $order = $action->convert($sale);

        return redirect()->route('sales.orders.show', $order)
            ->with('status', "Commande {$order->number} créée à partir du devis {$sale->number}. Vérifiez-la puis confirmez-la.");
    }

    private function transition(Sale $sale, \Closure $change, string $message): RedirectResponse
    {
        $this->ensureType($sale);
        $this->authorize('update', $sale);
        $change();

        return back()->with('status', $message);
    }
}
