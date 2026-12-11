<?php

namespace App\Http\Controllers\Finance;

use App\Enums\InvoiceKind;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Supplier;
use App\Support\Csv;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Soldes clients (créances) et fournisseurs (dettes), avec la part échue.
 */
class BalanceController extends Controller
{
    public function index(Request $request): View
    {
        $side = $this->side($request);

        return view('finance.balances.index', ['side' => $side, 'rows' => $this->rows($side)]);
    }

    public function export(Request $request): StreamedResponse
    {
        $side = $this->side($request);
        $rows = $this->rows($side);

        return Csv::download(($side === 'customers' ? 'creances-clients-' : 'dettes-fournisseurs-').now()->format('Y-m-d').'.csv',
            ['Code', 'Nom', 'Téléphone', 'Factures ouvertes', 'Reste dû', 'Dont échu', 'Plus ancienne échéance'],
            (function () use ($rows) {
                foreach ($rows as $r) {
                    yield [$r['partner']->code, $r['partner']->name, $r['partner']->phone, $r['count'], $r['balance'], $r['overdue'], $r['oldest']?->format('d/m/Y')];
                }
            })());
    }

    private function side(Request $request): string
    {
        $side = $request->query('side') === 'suppliers' ? 'suppliers' : 'customers';
        $company = app(CurrentCompany::class)->get();
        $permission = $side === 'suppliers' ? Permission::PurchasesView : Permission::SalesView;
        abort_unless($request->user()->hasPermission(Permission::FinanceView, $company) || $request->user()->hasPermission($permission, $company), 403);

        return $side;
    }

    /** @return Collection<int, array{partner: Customer|Supplier, count: int, balance: float, overdue: float, oldest: ?Carbon}> */
    private function rows(string $side): Collection
    {
        $customers = $side === 'customers';
        $column = $customers ? 'customer_id' : 'supplier_id';
        $invoices = Invoice::ofKind($customers ? InvoiceKind::Customer : InvoiceKind::Supplier)->open()
            ->get([$column, 'total', 'amount_paid', 'due_on', 'status', 'kind']);
        $partners = ($customers ? Customer::withTrashed() : Supplier::withTrashed())->whereIn('id', $invoices->pluck($column)->unique())->get()->keyBy('id');
        $today = now()->toDateString();

        return $invoices->groupBy($column)->map(fn ($group, $id) => [
            'partner' => $partners->get($id),
            'count' => $group->count(),
            'balance' => round($group->sum(fn ($i) => $i->balance()), 2),
            'overdue' => round($group->filter(fn ($i) => $i->due_on && $i->due_on->toDateString() < $today)->sum(fn ($i) => $i->balance()), 2),
            'oldest' => $group->pluck('due_on')->filter()->sort()->first(),
        ])->filter(fn ($r) => $r['partner'] && $r['balance'] > 0)->sortByDesc('balance')->values();
    }
}
