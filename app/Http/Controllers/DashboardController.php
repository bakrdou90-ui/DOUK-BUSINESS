<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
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
        ]);
    }
}
