<?php

namespace App\Http\Controllers\Finance;

use App\Actions\Finance\CancelPayment;
use App\Actions\Finance\RecordPayment;
use App\Actions\Finance\TransferFunds;
use App\Enums\InvoiceKind;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\PaymentRequest;
use App\Http\Requests\Finance\TransferRequest;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Supplier;
use App\Models\TransactionCategory;
use App\Models\TreasuryAccount;
use App\Support\Csv;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Opérations de trésorerie : règlements clients, paiements fournisseurs, recettes, dépenses et virements.
 */
class PaymentController extends Controller
{
    private function query(Request $request): Builder
    {
        $term = trim((string) $request->query('q'));
        $kind = PaymentKind::tryFrom((string) $request->query('kind'));

        return Payment::with(['account', 'customer', 'supplier', 'category', 'transferPayment.account', 'employee'])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('number', 'like', '%'.$term.'%')
                ->orWhere('reference', 'like', '%'.$term.'%')
                ->orWhere('payee', 'like', '%'.$term.'%')
                ->orWhereHas('customer', fn ($c) => $c->withTrashed()->where('name', 'like', '%'.$term.'%'))
                ->orWhereHas('supplier', fn ($c) => $c->withTrashed()->where('name', 'like', '%'.$term.'%'))))
            ->when($kind, fn ($q) => $q->where('kind', $kind))
            ->when($request->query('direction') === 'in', fn ($q) => $q->whereIn('kind', ['customer_payment', 'income', 'transfer_in']))
            ->when($request->query('direction') === 'out', fn ($q) => $q->whereIn('kind', ['supplier_payment', 'expense', 'transfer_out', 'salary_payment']))
            ->when($request->query('account'), fn ($q, $id) => $q->where('treasury_account_id', $id))
            ->when($request->query('category'), fn ($q, $id) => $q->where('transaction_category_id', $id))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('paid_on', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('paid_on', '<=', $d))
            ->latest('paid_on')->latest('id');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);
        $query = $this->query($request);
        $valid = (clone $query)->reorder()->validated()->whereNotIn('kind', ['transfer_in', 'transfer_out']);

        return view('finance.payments.index', [
            'payments' => (clone $query)->paginate($this->perPage($request))->withQueryString(),
            'totalIn' => (float) (clone $valid)->whereIn('kind', ['customer_payment', 'income'])->sum('amount_company'),
            'totalOut' => (float) (clone $valid)->whereIn('kind', ['supplier_payment', 'expense', 'salary_payment'])->sum('amount_company'),
            'accounts' => TreasuryAccount::orderBy('name')->pluck('name', 'id'),
            'categories' => TransactionCategory::orderBy('direction')->orderBy('name')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Payment::class);
        $payments = $this->query($request)->lazy(500);

        return Csv::download('operations-'.now()->format('Y-m-d').'.csv',
            ['Date', 'Numéro', 'Nature', 'Compte', 'Tiers', 'Catégorie', 'Mode', 'Référence', 'Montant', 'Devise', 'Contre-valeur', 'État'],
            (function () use ($payments) {
                foreach ($payments as $p) {
                    yield [$p->paid_on->format('d/m/Y'), $p->number, $p->kind->label(), $p->account->name, $p->counterparty(),
                        $p->category?->name, $p->method?->label(), $p->reference, $p->signedAmount(), $p->currency,
                        $p->kind->isIncoming() ? (float) $p->amount_company : -(float) $p->amount_company,
                        $p->isCancelled() ? 'Annulée' : 'Validée'];
                }
            })());
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Payment::class);
        $kind = PaymentKind::tryFrom((string) $request->query('kind'));
        $kind = $kind && in_array($kind, PaymentKind::entry(), true) ? $kind : PaymentKind::CustomerPayment;

        $partnerId = $request->integer('partner') ?: null;
        $invoices = collect();
        $prefill = null;
        if ($partnerId && in_array($kind, [PaymentKind::CustomerPayment, PaymentKind::SupplierPayment], true)) {
            $customer = $kind === PaymentKind::CustomerPayment;
            $invoices = Invoice::ofKind($customer ? InvoiceKind::Customer : InvoiceKind::Supplier)
                ->where($customer ? 'customer_id' : 'supplier_id', $partnerId)->open()
                ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id')->get();
            $prefill = $request->integer('invoice') ? $invoices->firstWhere('id', $request->integer('invoice')) : null;
        }

        return view('finance.payments.form', [
            'kind' => $kind,
            'partnerId' => $partnerId,
            'invoices' => $invoices,
            'prefill' => $prefill,
            'accounts' => TreasuryAccount::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'customers' => $kind === PaymentKind::CustomerPayment ? Customer::orderBy('name')->get(['id', 'code', 'name']) : collect(),
            'suppliers' => $kind === PaymentKind::SupplierPayment ? Supplier::orderBy('name')->get(['id', 'code', 'name']) : collect(),
            'categories' => TransactionCategory::where('is_active', true)->where('direction', $kind === PaymentKind::Income ? 'in' : 'out')->orderBy('name')->pluck('name', 'id'),
            'methods' => collect(PaymentMethod::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all(),
            'today' => now(Format::timezone())->toDateString(),
        ]);
    }

    public function store(PaymentRequest $request, RecordPayment $action): RedirectResponse
    {
        $payment = $action($request->kind(), $request->validated());

        return redirect()->route('finance.payments.show', $payment)->with('status', "{$payment->kind->label()} {$payment->number} enregistré(e).");
    }

    public function show(Payment $payment): View
    {
        $this->authorize('view', $payment);

        return view('finance.payments.show', ['payment' => $payment->load([
            'account', 'customer', 'supplier', 'category', 'user', 'canceller', 'allocations.invoice', 'transferPayment.account', 'employee',
        ])]);
    }

    public function print(Payment $payment): View
    {
        $this->authorize('view', $payment);

        return view('finance.payments.print', [
            'payment' => $payment->load(['account', 'customer', 'supplier', 'category', 'user', 'allocations.invoice', 'employee']),
            'company' => $payment->company,
        ]);
    }

    public function cancel(Payment $payment, CancelPayment $action): RedirectResponse
    {
        $this->authorize('update', $payment);
        $action($payment);

        return back()->with('status', "Opération {$payment->number} annulée.");
    }

    public function transferForm(): View
    {
        $this->authorize('create', Payment::class);

        return view('finance.payments.transfer', [
            'accounts' => TreasuryAccount::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'today' => now(Format::timezone())->toDateString(),
        ]);
    }

    public function transfer(TransferRequest $request, TransferFunds $action): RedirectResponse
    {
        [$out] = $action($request->validated());

        return redirect()->route('finance.payments.show', $out)->with('status', 'Virement enregistré.');
    }
}
