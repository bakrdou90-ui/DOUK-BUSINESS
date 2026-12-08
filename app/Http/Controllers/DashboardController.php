<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\CurrentCompany;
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

    public function __invoke(Request $request, CurrentCompany $current): View
    {
        $user = $request->user();
        $canStock = $user->can('stock.view');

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
        ];

        return view('dashboard.index', [
            'user' => $user,
            'company' => $current->get(),
            'stats' => $stats,
            'lowStockProducts' => $canStock ? Product::lowStock()->withStockTotal()->orderBy('name')->limit(8)->get() : collect(),
            'recentMovements' => $canStock ? StockMovement::with(['product', 'warehouse', 'user'])->latest('created_at')->latest('id')->limit(8)->get() : collect(),
            'recentLogins' => $user->loginActivities()->latest('created_at')->limit(5)->get(),
            'onboarding' => $this->onboarding($user, $current),
        ]);
    }
}
