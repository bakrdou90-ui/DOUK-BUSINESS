<?php

namespace App\Http\Controllers\Invoicing;

use App\Actions\Invoicing\CancelInvoice;
use App\Actions\Invoicing\IssueInvoice;
use App\Actions\Invoicing\SaveInvoice;
use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invoicing\InvoiceRequest;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\Csv;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Écrans communs aux factures clients (et avoirs) et aux factures fournisseurs.
 */
abstract class InvoiceDocumentController extends Controller
{
    /** Nature créée par ce contrôleur. */
    abstract protected function kind(): InvoiceKind;

    /** @return list<InvoiceKind> natures listées / consultables ici */
    abstract protected function kinds(): array;

    protected function route(string $action): string
    {
        return $this->kind()->routePrefix().'.'.$action;
    }

    protected function ensureKind(Invoice $invoice): void
    {
        abort_unless(in_array($invoice->kind, $this->kinds(), true), 404);
    }

    protected function query(Request $request): Builder
    {
        $term = trim((string) $request->query('q'));
        $partner = $this->kind()->isPurchase() ? 'supplier' : 'customer';
        $kind = InvoiceKind::tryFrom((string) $request->query('kind'));

        return Invoice::ofKind($kind && in_array($kind, $this->kinds(), true) ? $kind : $this->kinds())
            ->with($partner)
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('number', 'like', '%'.$term.'%')
                ->orWhere('reference', 'like', '%'.$term.'%')
                ->orWhereHas($partner, fn ($p) => $p->withTrashed()->where('name', 'like', '%'.$term.'%'))))
            ->when($request->query('status') === 'overdue', fn ($q) => $q->overdue())
            ->when(InvoiceStatus::tryFrom((string) $request->query('status')), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('partner'), fn ($q, $id) => $q->where($partner.'_id', $id))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('issued_on', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('issued_on', '<=', $d))
            ->orderByRaw('number is null desc')->latest('issued_on')->latest('id');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', [Invoice::class, $this->kind()]);
        $query = $this->query($request);
        $open = (clone $query)->reorder()->open();

        return view('invoices.index', [
            'kind' => $this->kind(),
            'invoices' => (clone $query)->paginate($this->perPage($request))->withQueryString(),
            'balance' => (float) (clone $open)->sum('total') - (float) (clone $open)->sum('amount_paid'),
            'overdue' => (clone $query)->reorder()->overdue()->count(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', [Invoice::class, $this->kind()]);
        $invoices = $this->query($request)->lazy(500);

        return Csv::download($this->kind()->routePrefix().'-'.now()->format('Y-m-d').'.csv',
            ['Nature', 'Numéro', 'Date', 'Échéance', $this->kind()->isPurchase() ? 'Fournisseur' : 'Client', 'Référence', 'Statut', 'Total HT', 'TVA', 'Total TTC', 'Payé', 'Reste dû'],
            (function () use ($invoices) {
                foreach ($invoices as $i) {
                    yield [$i->kind->label(), $i->displayNumber(), $i->issued_on->format('d/m/Y'), $i->due_on?->format('d/m/Y'),
                        $i->partner()?->name, $i->reference, $i->statusLabel(), (float) $i->subtotal, (float) $i->tax_total,
                        (float) $i->total, (float) $i->amount_paid, $i->status === InvoiceStatus::Cancelled ? 0 : $i->balance()];
                }
            })());
    }

    public function create(Request $request): View
    {
        $this->authorize('create', [Invoice::class, $this->kind()]);
        $partner = $this->kind()->isPurchase() ? 'supplier_id' : 'customer_id';

        return $this->form(new Invoice([
            'kind' => $this->kind(),
            'issued_on' => now(Format::timezone())->toDateString(),
            $partner => $request->integer('partner') ?: null,
        ]));
    }

    public function store(InvoiceRequest $request, SaveInvoice $action): RedirectResponse
    {
        $invoice = $action->create($this->kind(), $request->validated());

        return redirect()->route($this->route('show'), $invoice)->with('status', 'Brouillon enregistré. Vérifiez-le puis émettez la facture pour lui attribuer son numéro.');
    }

    public function show(Invoice $invoice): View
    {
        $this->ensureKind($invoice);
        $this->authorize('view', $invoice);

        return view('invoices.show', [
            'invoice' => $invoice->load(['customer', 'supplier', 'sale', 'purchaseOrder', 'warehouse', 'user', 'lines.product', 'creditNote', 'creditedInvoice', 'allocations.payment.account']),
            'kind' => $this->kind(),
        ]);
    }

    public function edit(Invoice $invoice): View|RedirectResponse
    {
        $this->ensureKind($invoice);
        $this->authorize('update', $invoice);

        if (! $invoice->isDraft()) {
            return redirect()->route($this->route('show'), $invoice)->with('error', 'Une facture émise ne peut plus être modifiée.');
        }

        return $this->form($invoice->load('lines'));
    }

    public function update(InvoiceRequest $request, Invoice $invoice, SaveInvoice $action): RedirectResponse
    {
        $this->ensureKind($invoice);
        $action->update($invoice, $request->validated());

        return redirect()->route($this->route('show'), $invoice)->with('status', 'Brouillon mis à jour.');
    }

    public function destroy(Invoice $invoice, SaveInvoice $action): RedirectResponse
    {
        $this->ensureKind($invoice);
        $this->authorize('update', $invoice);
        $action->delete($invoice);

        return redirect()->route($this->route('index'))->with('status', 'Brouillon supprimé.');
    }

    public function issue(Invoice $invoice, IssueInvoice $action): RedirectResponse
    {
        $this->ensureKind($invoice);
        $this->authorize('update', $invoice);
        $invoice = $action($invoice);

        return redirect()->route($this->route('show'), $invoice)->with('status', "Facture {$invoice->number} émise.");
    }

    public function cancel(Request $request, Invoice $invoice, CancelInvoice $action): RedirectResponse
    {
        $this->ensureKind($invoice);
        $this->authorize('update', $invoice);
        $credit = $action($invoice, mb_substr(trim((string) $request->input('reason')), 0, 500) ?: null);

        return $credit
            ? redirect()->route('invoices.show', $credit)->with('status', "Facture {$invoice->number} annulée par l'avoir {$credit->number}.")
            : back()->with('status', "Facture {$invoice->number} annulée.");
    }

    public function print(Invoice $invoice): View
    {
        $this->ensureKind($invoice);
        $this->authorize('view', $invoice);

        return view('invoices.print', [
            'invoice' => $invoice->load(['customer', 'supplier', 'lines', 'user', 'sale', 'creditedInvoice']),
            'company' => $invoice->company,
        ]);
    }

    protected function form(Invoice $invoice): View
    {
        $purchase = $this->kind()->isPurchase();
        $partnerColumn = $purchase ? 'supplier_id' : 'customer_id';
        $partnerModel = $purchase ? Supplier::class : Customer::class;

        return view('invoices.form', [
            'invoice' => $invoice,
            'kind' => $this->kind(),
            'partners' => $partnerModel::where('is_active', true)
                ->when($invoice->{$partnerColumn}, fn ($q, $id) => $q->orWhere('id', $id))
                ->orderBy('name')->get(['id', 'code', 'name']),
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->pluck('name', 'id'),
            'products' => Product::where('is_active', true)->orderBy('name')
                ->get(['id', 'sku', 'name', 'unit', 'sale_price', 'purchase_price', 'tax_rate', 'track_stock']),
        ]);
    }
}
