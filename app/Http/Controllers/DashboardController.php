<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceKind;
use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\TreasuryAccount;
use App\Models\User;
use App\Services\Reports\BusinessReports;
use App\Support\CurrentCompany;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Étapes de démarrage d'une nouvelle entreprise (affichées tant qu'elles ne sont pas toutes faites).
     *
     * @return list<array{label: string, done: bool, url: ?string}>|null
     */
    private function onboarding(User $user, CurrentCompany $current): ?array
    {
        $company = $current->get();

        if (! $user->can('update', $company)) {
            return null;
        }

        $steps = [
            ['label' => 'Compléter la fiche de l\'entreprise (NIF, téléphone, adresse)', 'done' => filled($company->tax_id) && filled($company->phone), 'url' => route('companies.edit', $company)],
            ['label' => 'Créer vos catégories de produits', 'done' => Category::exists(), 'url' => route('categories.index')],
            ['label' => 'Ajouter ou importer vos produits', 'done' => Product::exists(), 'url' => route('products.import')],
            ['label' => 'Enregistrer votre stock (entrée ou inventaire)', 'done' => StockMovement::exists(), 'url' => route('stock.movements.create')],
            ['label' => 'Inviter votre équipe', 'done' => $company->users()->count() > 1, 'url' => route('members.create')],
        ];

        return collect($steps)->every('done') ? null : $steps;
    }

    /**
     * Indicateurs financiers et graphiques (chacun seulement si l'utilisateur a la permission du module).
     *
     * @return array<string, mixed>
     */
    private function finance(User $user, BusinessReports $reports): array
    {
        $data = [];
        if ($user->can('sales.view')) {
            $data['revenue'] = $reports->revenueLastMonths(12);
            $data['receivables'] = (float) Invoice::ofKind(InvoiceKind::Customer)->open()->sum(DB::raw('total - amount_paid'));
            $data['overdue'] = (float) Invoice::ofKind(InvoiceKind::Customer)->overdue()->sum(DB::raw('total - amount_paid'));
        }
        if ($user->can('purchases.view')) {
            $data['payables'] = (float) Invoice::ofKind(InvoiceKind::Supplier)->open()->sum(DB::raw('total - amount_paid'));
        }
        if ($user->can('finance.view')) {
            $currency = app(CurrentCompany::class)->get()->currency;
            $data['treasury'] = TreasuryAccount::where('is_active', true)->where('currency', $currency)->get()->sum(fn ($a) => $a->balance());
            $data['cashflow'] = $reports->cashFlow(now()->startOfMonth()->subMonths(5)->toDateString(), now()->toDateString());
        }

        return $data;
    }

    public function __invoke(Request $request, CurrentCompany $current, BusinessReports $reports): View
    {
        $user = $request->user();
        $canStock = $user->can('stock.view');
        $canSales = $user->can('sales.view');
        $monthStart = now(Format::timezone())->startOfMonth()->toDateString();

        $stats = [
            'companies' => $user->accessibleCompanies()->count(),
            'products' => $user->can('products.view') ? Product::where('is_active', true)->count() : null,
            'low_stock' => $canStock ? Product::lowStock()->count() : null,
            'stock_value' => $canStock
                ? (float) StockLevel::query()
                    ->join('products', 'products.id', '=', 'stock_levels.product_id')
                    ->whereNull('products.deleted_at')
                    ->sum(DB::raw('stock_levels.quantity * products.purchase_price'))
                : null,
            'sales_month' => $canSales
                ? (float) Sale::ofType(SaleType::Order)->whereIn('status', [SaleStatus::Confirmed, SaleStatus::PartiallyDelivered, SaleStatus::Delivered])
                    ->where('issued_on', '>=', $monthStart)->sum('total')
                : null,
            'orders_to_deliver' => $canSales
                ? Sale::ofType(SaleType::Order)->whereIn('status', [SaleStatus::Confirmed, SaleStatus::PartiallyDelivered])->count()
                : null,
            'customers' => $canSales ? Customer::where('is_active', true)->count() : null,
            'open_quotes' => $canSales
                ? Sale::ofType(SaleType::Quote)->whereIn('status', [SaleStatus::Draft, SaleStatus::Sent])->count()
                : null,
        ];

        return view('dashboard.index', [
            'user' => $user,
            'company' => $current->get(),
            'stats' => $stats,
            'lowStockProducts' => $canStock ? Product::lowStock()->withStockTotal()->orderBy('name')->limit(8)->get() : collect(),
            'recentMovements' => $canStock ? StockMovement::with(['product', 'warehouse', 'user'])->latest('created_at')->latest('id')->limit(8)->get() : collect(),
            'recentSales' => $canSales ? Sale::with('customer')->latest('issued_on')->latest('id')->limit(6)->get() : collect(),
            'recentLogins' => $user->loginActivities()->latest('created_at')->limit(5)->get(),
            'onboarding' => $this->onboarding($user, $current),
            'finance' => $this->finance($user, $reports),
        ]);
    }
}
