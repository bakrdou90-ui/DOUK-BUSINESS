<?php

namespace App\Services\Reports;

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentKind;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\CurrentCompany;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Calculs des rapports de gestion. Toutes les requêtes sont limitées à l'entreprise active ;
 * les montants sont en monnaie de l'entreprise, hors taxes sauf mention contraire.
 *
 * Chiffre d'affaires = factures clients émises (y compris celles annulées depuis) − avoirs :
 * une facture annulée est ainsi compensée par son avoir, à la date de l'avoir.
 */
class BusinessReports
{
    public function __construct(private readonly CurrentCompany $current) {}

    private function companyId(): int
    {
        return $this->current->id();
    }

    /** Lignes de factures émises d'une nature, avec un signe (+1 facture, −1 avoir). */
    private function salesLines(string $from, string $to): Builder
    {
        return DB::table('invoice_lines')
            ->join('invoices', 'invoices.id', '=', 'invoice_lines.invoice_id')
            ->where('invoices.company_id', $this->companyId())
            ->whereIn('invoices.kind', [InvoiceKind::Customer->value, InvoiceKind::CreditNote->value])
            ->where('invoices.status', '!=', InvoiceStatus::Draft->value)
            ->whereDate('invoices.issued_on', '>=', $from)->whereDate('invoices.issued_on', '<=', $to);
    }

    private function sign(): string
    {
        return "(case when invoices.kind = '".InvoiceKind::CreditNote->value."' then -1 else 1 end)";
    }

    /**
     * Ventes par client, par produit ou par mois.
     *
     * @return Collection<int, object{key: mixed, label: string, quantity: float, revenue: float, tax: float, count: int}>
     */
    public function sales(string $from, string $to, string $by = 'customer'): Collection
    {
        $s = $this->sign();
        $query = $this->salesLines($from, $to)
            ->selectRaw("sum({$s} * invoice_lines.total_ht) as revenue, sum({$s} * invoice_lines.tax_amount) as tax, sum({$s} * invoice_lines.quantity) as quantity, count(distinct invoices.id) as count");

        $rows = match ($by) {
            'product' => $query->leftJoin('products', 'products.id', '=', 'invoice_lines.product_id')
                ->selectRaw("coalesce(products.id, 0) as k, coalesce(products.name, 'Lignes libres et prestations') as label")
                ->groupByRaw("coalesce(products.id, 0), coalesce(products.name, 'Lignes libres et prestations')")->get(),
            'month' => $query->selectRaw($this->monthExpression('invoices.issued_on').' as k')->groupByRaw($this->monthExpression('invoices.issued_on'))->get()
                ->each(fn ($r) => $r->label = $this->monthLabel($r->k)),
            default => $query->join('customers', 'customers.id', '=', 'invoices.customer_id')
                ->selectRaw('customers.id as k, customers.name as label')->groupBy('customers.id', 'customers.name')->get(),
        };

        return $rows->map(fn ($r) => (object) ['key' => $r->k, 'label' => $r->label, 'short' => $by === 'month' ? $this->monthLabel($r->k, true) : $r->label, 'quantity' => round((float) $r->quantity, 3),
            'revenue' => round((float) $r->revenue, 2), 'tax' => round((float) $r->tax, 2), 'count' => (int) $r->count])
            ->sortBy($by === 'month' ? 'key' : fn ($r) => -$r->revenue)->values();
    }

    /**
     * Marge par produit : chiffre d'affaires HT − coût d'achat (quantité × prix d'achat actuel du produit).
     *
     * @return Collection<int, object>
     */
    public function margins(string $from, string $to): Collection
    {
        $s = $this->sign();

        return $this->salesLines($from, $to)
            ->join('products', 'products.id', '=', 'invoice_lines.product_id')
            ->selectRaw("products.id as id, products.name as name, products.sku as sku, products.purchase_price as cost,
                sum({$s} * invoice_lines.quantity) as quantity, sum({$s} * invoice_lines.total_ht) as revenue")
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.purchase_price')->get()
            ->map(function ($r) {
                $revenue = round((float) $r->revenue, 2);
                $cost = round((float) $r->quantity * (float) $r->cost, 2);

                return (object) ['id' => $r->id, 'name' => $r->name, 'sku' => $r->sku, 'quantity' => round((float) $r->quantity, 3),
                    'revenue' => $revenue, 'cost' => $cost, 'margin' => round($revenue - $cost, 2),
                    'rate' => $revenue > 0 ? round(($revenue - $cost) / $revenue * 100, 1) : null];
            })->sortByDesc('margin')->values();
    }

    /** @return Collection<int, object> achats par fournisseur ou par mois (factures fournisseurs non annulées) */
    public function purchases(string $from, string $to, string $by = 'supplier'): Collection
    {
        $query = DB::table('invoices')->where('invoices.company_id', $this->companyId())
            ->where('kind', InvoiceKind::Supplier->value)->whereNotIn('status', [InvoiceStatus::Draft->value, InvoiceStatus::Cancelled->value])
            ->whereDate('issued_on', '>=', $from)->whereDate('issued_on', '<=', $to)
            ->selectRaw('sum(subtotal) as revenue, sum(tax_total) as tax, sum(total) as total, sum(total - amount_paid) as due, count(*) as count');

        $rows = $by === 'month'
            ? $query->selectRaw($this->monthExpression('issued_on').' as k')->groupByRaw($this->monthExpression('issued_on'))->get()
                ->each(fn ($r) => $r->label = $this->monthLabel($r->k))
            : $query->join('suppliers', 'suppliers.id', '=', 'invoices.supplier_id')
                ->selectRaw('suppliers.id as k, suppliers.name as label')->groupBy('suppliers.id', 'suppliers.name')->get();

        return $rows->map(fn ($r) => (object) ['key' => $r->k, 'label' => $r->label, 'short' => $by === 'month' ? $this->monthLabel($r->k, true) : $r->label,
            'revenue' => round((float) $r->revenue, 2), 'tax' => round((float) $r->tax, 2), 'total' => round((float) $r->total, 2), 'due' => round((float) $r->due, 2), 'count' => (int) $r->count])
            ->sortBy($by === 'month' ? 'key' : fn ($r) => -$r->total)->values();
    }

    /**
     * Balance âgée des créances (clients) ou des dettes (fournisseurs) à une date.
     *
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array<string, float>}
     */
    public function aging(string $side = 'customers', ?string $date = null): array
    {
        $date ??= now()->toDateString();
        $asOf = Carbon::parse($date);
        $kind = $side === 'suppliers' ? InvoiceKind::Supplier : InvoiceKind::Customer;
        $relation = $side === 'suppliers' ? 'supplier' : 'customer';
        $buckets = ['not_due' => 0.0, 'd30' => 0.0, 'd60' => 0.0, 'd90' => 0.0, 'over' => 0.0, 'total' => 0.0];

        $rows = Invoice::with($relation)->ofKind($kind)->open()->get()
            ->groupBy(fn ($i) => $i->{$relation.'_id'})
            ->map(function ($invoices) use ($asOf, $buckets, $relation) {
                $row = $buckets;
                foreach ($invoices as $invoice) {
                    $balance = $invoice->balance();
                    $late = $invoice->due_on && $invoice->due_on->lt($asOf) ? (int) $invoice->due_on->diffInDays($asOf) : 0;
                    $key = match (true) {
                        $late <= 0 => 'not_due', $late <= 30 => 'd30', $late <= 60 => 'd60', $late <= 90 => 'd90', default => 'over',
                    };
                    $row[$key] += $balance;
                    $row['total'] += $balance;
                }

                return ['partner' => $invoices->first()->{$relation}, 'count' => $invoices->count()] + array_map(fn ($v) => round($v, 2), $row);
            })->filter(fn ($r) => $r['total'] > 0)->sortByDesc('total')->values();

        $totals = [];
        foreach (array_keys($buckets) as $key) {
            $totals[$key] = round($rows->sum($key), 2);
        }

        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Valorisation du stock au prix d'achat, par produit (avec dépôt optionnel).
     *
     * @return Collection<int, object>
     */
    public function stockValuation(?int $warehouseId = null): Collection
    {
        return DB::table('stock_levels')
            ->join('products', 'products.id', '=', 'stock_levels.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('stock_levels.company_id', $this->companyId())->whereNull('products.deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('stock_levels.warehouse_id', $warehouseId))
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.purchase_price', 'products.sale_price', 'categories.name')
            ->havingRaw('sum(stock_levels.quantity) <> 0')
            ->selectRaw('products.id, products.name, products.sku, products.purchase_price as cost, products.sale_price as price,
                categories.name as category, sum(stock_levels.quantity) as quantity')
            ->orderBy('products.name')->get()
            ->map(fn ($r) => (object) ['id' => $r->id, 'name' => $r->name, 'sku' => $r->sku, 'category' => $r->category ?? 'Sans catégorie',
                'quantity' => round((float) $r->quantity, 3), 'cost' => (float) $r->cost, 'price' => (float) $r->price,
                'value' => round((float) $r->quantity * (float) $r->cost, 2), 'sale_value' => round((float) $r->quantity * (float) $r->price, 2)]);
    }

    /**
     * Flux de trésorerie par mois (hors virements internes), en monnaie de l'entreprise.
     *
     * @return Collection<int, object{key: string, label: string, in: float, out: float, net: float}>
     */
    public function cashFlow(string $from, string $to): Collection
    {
        $incoming = array_map(fn ($k) => $k->value, array_filter(PaymentKind::cases(), fn ($k) => $k->isIncoming() && ! $k->isTransfer()));
        $outgoing = array_map(fn ($k) => $k->value, array_filter(PaymentKind::cases(), fn ($k) => ! $k->isIncoming() && ! $k->isTransfer()));
        $in = "'".implode("','", $incoming)."'";
        $out = "'".implode("','", $outgoing)."'";
        $month = $this->monthExpression('paid_on');

        $rows = DB::table('payments')->where('company_id', $this->companyId())->where('status', Payment::STATUS_VALIDATED)
            ->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)
            ->selectRaw("{$month} as k, sum(case when kind in ({$in}) then amount_company else 0 end) as cash_in,
                sum(case when kind in ({$out}) then amount_company else 0 end) as cash_out")
            ->groupByRaw($month)->get()->keyBy('k');

        return collect($this->months($from, $to))->map(fn ($k) => (object) [
            'key' => $k, 'label' => $this->monthLabel($k), 'short' => $this->monthLabel($k, true),
            'in' => round((float) ($rows[$k]->cash_in ?? 0), 2), 'out' => round((float) ($rows[$k]->cash_out ?? 0), 2),
            'net' => round((float) ($rows[$k]->cash_in ?? 0) - (float) ($rows[$k]->cash_out ?? 0), 2),
        ]);
    }

    /** @return Collection<int, object{category: string, direction: string, amount: float}> dépenses et recettes diverses par catégorie */
    public function cashByCategory(string $from, string $to): Collection
    {
        return DB::table('payments')->join('transaction_categories', 'transaction_categories.id', '=', 'payments.transaction_category_id')
            ->where('payments.company_id', $this->companyId())->where('payments.status', Payment::STATUS_VALIDATED)
            ->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)
            ->groupBy('transaction_categories.name', 'transaction_categories.direction')
            ->selectRaw('transaction_categories.name as category, transaction_categories.direction as direction, sum(amount_company) as amount')
            ->orderByDesc('amount')->get()
            ->map(fn ($r) => (object) ['category' => $r->category, 'direction' => $r->direction, 'amount' => round((float) $r->amount, 2)]);
    }

    /**
     * Compte de résultat simplifié à partir de la comptabilité (classes 6 et 7, hors 8).
     *
     * @return array{income: Collection<int, object>, expenses: Collection<int, object>, total_income: float, total_expenses: float, result: float}
     */
    public function incomeStatement(string $from, string $to): array
    {
        $rows = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('journal_entries.company_id', $this->companyId())->whereIn('ledger_accounts.class', [6, 7])
            ->whereDate('journal_entries.entry_date', '>=', $from)->whereDate('journal_entries.entry_date', '<=', $to)
            ->groupBy('ledger_accounts.id', 'ledger_accounts.code', 'ledger_accounts.name', 'ledger_accounts.class')
            ->selectRaw('ledger_accounts.id, ledger_accounts.code, ledger_accounts.name, ledger_accounts.class, sum(journal_lines.debit) as debit, sum(journal_lines.credit) as credit')
            ->orderBy('ledger_accounts.code')->get();

        $income = $rows->where('class', 7)->map(fn ($r) => (object) ['id' => $r->id, 'code' => $r->code, 'name' => $r->name, 'amount' => round((float) $r->credit - (float) $r->debit, 2)])->values();
        $expenses = $rows->where('class', 6)->map(fn ($r) => (object) ['id' => $r->id, 'code' => $r->code, 'name' => $r->name, 'amount' => round((float) $r->debit - (float) $r->credit, 2)])->values();
        $ti = round($income->sum('amount'), 2);
        $te = round($expenses->sum('amount'), 2);

        return ['income' => $income, 'expenses' => $expenses, 'total_income' => $ti, 'total_expenses' => $te, 'result' => round($ti - $te, 2)];
    }

    /** Chiffre d'affaires HT des 12 derniers mois (graphique du tableau de bord). */
    public function revenueLastMonths(int $months = 12): Collection
    {
        $to = now()->endOfMonth()->toDateString();
        $from = now()->startOfMonth()->subMonths($months - 1)->toDateString();
        $rows = $this->sales($from, $to, 'month')->keyBy('key');

        return collect($this->months($from, $to))->map(fn ($k) => (object) ['key' => $k, 'label' => $this->monthLabel($k, true), 'value' => $rows[$k]->revenue ?? 0.0]);
    }

    /** @return list<string> mois AAAA-MM couverts par la période */
    public function months(string $from, string $to): array
    {
        $months = [];
        for ($d = Carbon::parse($from)->startOfMonth(); $d->lte(Carbon::parse($to)); $d->addMonth()) {
            $months[] = $d->format('Y-m');
        }

        return $months;
    }

    public function monthLabel(string $key, bool $short = false): string
    {
        $date = Carbon::createFromFormat('Y-m-d', $key.'-01')->locale('fr');

        return $short ? ucfirst($date->translatedFormat('M y')) : ucfirst($date->translatedFormat('F Y'));
    }

    private function monthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb' => "date_format({$column}, '%Y-%m')",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            default => "strftime('%Y-%m', {$column})",
        };
    }
}
