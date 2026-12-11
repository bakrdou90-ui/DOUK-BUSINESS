<?php

namespace App\Http\Controllers\Sales;

use App\Actions\Sales\ChangeSaleStatus;
use App\Actions\Sales\SaveSale;
use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\SaleRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Warehouse;
use App\Support\Csv;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Écrans communs aux devis et aux commandes clients.
 */
abstract class SaleDocumentController extends Controller
{
    abstract protected function type(): SaleType;

    /** Un devis n'est accessible que par /sales/quotes, une commande par /sales/orders. */
    protected function ensureType(Sale $sale): void
    {
        abort_unless($sale->type === $this->type(), 404);
    }

    protected function routeName(string $action): string
    {
        return 'sales.'.$this->type()->slug().'.'.$action;
    }

    protected function query(Request $request): Builder
    {
        $term = trim((string) $request->query('q'));
        $status = SaleStatus::tryFrom((string) $request->query('status'));

        return Sale::ofType($this->type())
            ->with('customer')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('number', 'like', '%'.$term.'%')
                ->orWhere('customer_reference', 'like', '%'.$term.'%')
                ->orWhereHas('customer', fn ($c) => $c->withTrashed()->where('name', 'like', '%'.$term.'%'))))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->query('customer'), fn ($q, $id) => $q->where('customer_id', $id))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('issued_on', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('issued_on', '<=', $d))
            ->latest('issued_on')->latest('id');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sale::class);
        $query = $this->query($request);

        return view('sales.index', [
            'type' => $this->type(),
            'sales' => (clone $query)->paginate($this->perPage($request))->withQueryString(),
            'sum' => (float) (clone $query)->where('status', '!=', SaleStatus::Cancelled)->reorder()->sum('total'),
            'statuses' => SaleStatus::for($this->type()),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Sale::class);
        $sales = $this->query($request)->lazy(500);

        return Csv::download($this->type()->slug().'-'.now()->format('Y-m-d').'.csv',
            ['Numéro', 'Date', 'Client', 'Référence client', 'Statut', 'Total HT', 'TVA', 'Total TTC'],
            (function () use ($sales) {
                foreach ($sales as $sale) {
                    yield [$sale->number, $sale->issued_on->format('d/m/Y'), $sale->customer->name, $sale->customer_reference,
                        $sale->status->label(), (float) $sale->subtotal, (float) $sale->tax_total, (float) $sale->total];
                }
            })());
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Sale::class);

        $sale = new Sale([
            'type' => $this->type(),
            'issued_on' => now(Format::timezone())->toDateString(),
            'due_on' => $this->type() === SaleType::Quote ? now(Format::timezone())->addDays(30)->toDateString() : null,
            'customer_id' => $request->integer('customer') ?: null,
            'warehouse_id' => Warehouse::where('is_default', true)->value('id'),
        ]);

        return $this->form($sale);
    }

    public function store(SaleRequest $request, SaveSale $action): RedirectResponse
    {
        $sale = $action->create($this->type(), $request->validated());

        return redirect()->route($this->routeName('show'), $sale)->with('status', "{$this->type()->label()} {$sale->number} enregistré(e) en brouillon.");
    }

    public function show(Sale $sale): View
    {
        $this->ensureType($sale);
        $this->authorize('view', $sale);

        return view('sales.show', [
            'sale' => $sale->load(['customer', 'warehouse', 'user', 'lines.product', 'quote', 'order', 'deliveries.warehouse', 'invoices']),
            'type' => $this->type(),
        ]);
    }

    public function edit(Sale $sale): View|RedirectResponse
    {
        $this->ensureType($sale);
        $this->authorize('update', $sale);

        if (! $sale->isEditable()) {
            return redirect()->route($this->routeName('show'), $sale)->with('error', 'Ce document ne peut plus être modifié.');
        }

        return $this->form($sale->load('lines'));
    }

    public function update(SaleRequest $request, Sale $sale, SaveSale $action): RedirectResponse
    {
        $this->ensureType($sale);
        $action->update($sale, $request->validated());

        return redirect()->route($this->routeName('show'), $sale)->with('status', 'Document mis à jour.');
    }

    public function print(Sale $sale): View
    {
        $this->ensureType($sale);
        $this->authorize('view', $sale);

        return view('sales.print', ['sale' => $sale->load(['customer', 'lines', 'user']), 'company' => $sale->company]);
    }

    public function cancel(Sale $sale, ChangeSaleStatus $action): RedirectResponse
    {
        $this->ensureType($sale);
        $this->authorize('update', $sale);
        $action->cancel($sale);

        return back()->with('status', "{$this->type()->label()} {$sale->number} annulé(e).");
    }

    public function duplicate(Sale $sale, SaveSale $action): RedirectResponse
    {
        $this->ensureType($sale);
        $this->authorize('view', $sale);
        $this->authorize('create', Sale::class);

        $copy = $action->copy($sale->load('lines'), $this->type(), ['quote_id' => null]);

        return redirect()->route($this->routeName('edit'), $copy)->with('status', "Copie créée : {$copy->number}.");
    }

    protected function form(Sale $sale): View
    {
        $products = Product::where('is_active', true)->orderBy('name')
            ->get(['id', 'sku', 'name', 'unit', 'sale_price', 'tax_rate', 'track_stock']);

        return view('sales.form', [
            'sale' => $sale,
            'type' => $this->type(),
            'customers' => Customer::where('is_active', true)
                ->when($sale->customer_id, fn ($q) => $q->orWhere('id', $sale->customer_id))
                ->orderBy('name')->get(['id', 'code', 'name']),
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->pluck('name', 'id'),
            'products' => $products,
        ]);
    }
}
