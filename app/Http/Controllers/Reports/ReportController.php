<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Services\Reports\BusinessReports;
use App\Support\Csv;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rapports de gestion : chaque rapport s'affiche à l'écran et s'exporte en Excel (?export=csv).
 * Accès : permission « Voir les rapports » + permission du module concerné.
 */
class ReportController extends Controller
{
    public function __construct(private readonly BusinessReports $reports) {}

    public function index(Request $request): View
    {
        $this->authorize('reports.view');
        $user = $request->user();

        return view('reports.index', ['available' => [
            'sales' => $user->can('sales.view'), 'purchases' => $user->can('purchases.view'),
            'stock' => $user->can('stock.view'), 'finance' => $user->can('finance.view'), 'accounting' => $user->can('accounting.view'),
        ]]);
    }

    public function sales(Request $request): View|StreamedResponse
    {
        $this->allow('sales.view');
        [$from, $to] = $this->period($request);
        $by = in_array($request->query('by'), ['customer', 'product', 'month'], true) ? $request->query('by') : 'customer';
        $rows = $this->reports->sales($from, $to, $by);

        if ($request->query('export') === 'csv') {
            return Csv::download("ventes-par-{$by}-{$from}-{$to}.csv",
                [['customer' => 'Client', 'product' => 'Produit', 'month' => 'Mois'][$by], 'Quantité', 'Factures', 'CA HT', 'TVA', 'CA TTC'],
                $rows->map(fn ($r) => [$r->label, $r->quantity, $r->count, $r->revenue, $r->tax, round($r->revenue + $r->tax, 2)]));
        }

        return view('reports.sales', compact('rows', 'from', 'to', 'by'));
    }

    public function margins(Request $request): View|StreamedResponse
    {
        $this->allow('sales.view');
        $this->allow('products.view');
        [$from, $to] = $this->period($request);
        $rows = $this->reports->margins($from, $to);

        if ($request->query('export') === 'csv') {
            return Csv::download("marges-{$from}-{$to}.csv", ['Référence', 'Produit', 'Quantité vendue', 'CA HT', 'Coût d\'achat', 'Marge', 'Taux de marge (%)'],
                $rows->map(fn ($r) => [$r->sku, $r->name, $r->quantity, $r->revenue, $r->cost, $r->margin, $r->rate]));
        }

        return view('reports.margins', compact('rows', 'from', 'to'));
    }

    public function purchases(Request $request): View|StreamedResponse
    {
        $this->allow('purchases.view');
        [$from, $to] = $this->period($request);
        $by = $request->query('by') === 'month' ? 'month' : 'supplier';
        $rows = $this->reports->purchases($from, $to, $by);

        if ($request->query('export') === 'csv') {
            return Csv::download("achats-par-{$by}-{$from}-{$to}.csv", [$by === 'month' ? 'Mois' : 'Fournisseur', 'Factures', 'Montant HT', 'TVA', 'Montant TTC', 'Reste à payer'],
                $rows->map(fn ($r) => [$r->label, $r->count, $r->revenue, $r->tax, $r->total, $r->due]));
        }

        return view('reports.purchases', compact('rows', 'from', 'to', 'by'));
    }

    public function aging(Request $request): View|StreamedResponse
    {
        $side = $request->query('side') === 'suppliers' ? 'suppliers' : 'customers';
        $this->allow($side === 'suppliers' ? 'purchases.view' : 'sales.view');
        $data = $this->reports->aging($side, now(Format::timezone())->toDateString());

        if ($request->query('export') === 'csv') {
            return Csv::download("balance-agee-{$side}-".now()->format('Y-m-d').'.csv',
                [$side === 'suppliers' ? 'Fournisseur' : 'Client', 'Factures', 'Non échu', '1-30 jours', '31-60 jours', '61-90 jours', 'Plus de 90 jours', 'Total'],
                $data['rows']->map(fn ($r) => [$r['partner']?->name, $r['count'], $r['not_due'], $r['d30'], $r['d60'], $r['d90'], $r['over'], $r['total']]));
        }

        return view('reports.aging', $data + ['side' => $side]);
    }

    public function stock(Request $request): View|StreamedResponse
    {
        $this->allow('stock.view');
        $warehouseId = $request->integer('warehouse') ?: null;
        $rows = $this->reports->stockValuation($warehouseId);

        if ($request->query('export') === 'csv') {
            return Csv::download('valorisation-stock-'.now()->format('Y-m-d').'.csv',
                ['Référence', 'Produit', 'Catégorie', 'Quantité', 'Prix d\'achat', 'Valeur d\'achat', 'Prix de vente', 'Valeur de vente'],
                $rows->map(fn ($r) => [$r->sku, $r->name, $r->category, $r->quantity, $r->cost, $r->value, $r->price, $r->sale_value]));
        }

        return view('reports.stock', [
            'rows' => $rows, 'warehouses' => Warehouse::orderBy('name')->pluck('name', 'id'), 'warehouseId' => $warehouseId,
            'byCategory' => $rows->groupBy('category')->map(fn ($g) => $g->sum('value'))->sortDesc(),
        ]);
    }

    public function cashFlow(Request $request): View|StreamedResponse
    {
        $this->allow('finance.view');
        [$from, $to] = $this->period($request);
        $rows = $this->reports->cashFlow($from, $to);

        if ($request->query('export') === 'csv') {
            return Csv::download("flux-tresorerie-{$from}-{$to}.csv", ['Mois', 'Encaissements', 'Décaissements', 'Solde du mois'],
                $rows->map(fn ($r) => [$r->label, $r->in, $r->out, $r->net]));
        }

        return view('reports.cash-flow', ['rows' => $rows, 'categories' => $this->reports->cashByCategory($from, $to), 'from' => $from, 'to' => $to]);
    }

    public function incomeStatement(Request $request): View|StreamedResponse
    {
        $this->allow('accounting.view');
        [$from, $to] = $this->period($request);
        $data = $this->reports->incomeStatement($from, $to);

        if ($request->query('export') === 'csv') {
            return Csv::download("compte-de-resultat-{$from}-{$to}.csv", ['Compte', 'Intitulé', 'Produits', 'Charges'],
                $data['income']->map(fn ($r) => [$r->code, $r->name, $r->amount, ''])
                    ->concat($data['expenses']->map(fn ($r) => [$r->code, $r->name, '', $r->amount]))
                    ->push(['', 'Résultat', $data['result'], '']));
        }

        return view('reports.income-statement', $data + ['from' => $from, 'to' => $to]);
    }

    private function allow(string $permission): void
    {
        $this->authorize('reports.view');
        $this->authorize($permission);
    }

    /** @return array{0: string, 1: string} période choisie (préréglages ou dates), par défaut l'année en cours */
    private function period(Request $request): array
    {
        $now = now(Format::timezone());
        $preset = match ($request->query('range')) {
            'month' => [$now->copy()->startOfMonth(), $now->copy()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'quarter' => [$now->copy()->startOfQuarter(), $now->copy()],
            'last_year' => [$now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear()],
            default => null,
        };
        if ($preset) {
            return [$preset[0]->toDateString(), $preset[1]->toDateString()];
        }
        $date = function (string $key) use ($request): ?string {
            $value = (string) $request->query($key);

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) ? Carbon::parse($value)->toDateString() : null;
        };
        $from = $date('from') ?? $now->copy()->startOfYear()->toDateString();
        $to = $date('to') ?? $now->toDateString();

        return $from <= $to ? [$from, $to] : [$to, $from];
    }
}
