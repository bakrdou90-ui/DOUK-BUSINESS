<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InvoiceKind;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\TreasuryAccount;
use App\Services\Reports\BusinessReports;
use App\Support\CurrentCompany;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Indicateurs de l'écran d'accueil mobile (chaque bloc selon les permissions de l'utilisateur).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, BusinessReports $reports, CurrentCompany $current): JsonResponse
    {
        $user = $request->user();
        $company = $current->get();
        $tz = Format::timezone();
        $data = ['company' => ['id' => $company->id, 'name' => $company->name, 'currency' => $company->currency]];

        if ($user->can('stock.view')) {
            $data['stock'] = ['low_stock' => Product::lowStock()->count()];
        }
        if ($user->can('sales.view')) {
            $month = $reports->sales(now($tz)->startOfMonth()->toDateString(), now($tz)->toDateString(), 'month');
            $data['sales'] = [
                'revenue_month' => round($month->sum('revenue'), 2),
                'receivables' => (float) Invoice::ofKind(InvoiceKind::Customer)->open()->sum(DB::raw('total - amount_paid')),
                'overdue' => (float) Invoice::ofKind(InvoiceKind::Customer)->overdue()->sum(DB::raw('total - amount_paid')),
                'revenue_12_months' => $reports->revenueLastMonths(12)->map(fn ($r) => ['month' => $r->key, 'revenue' => $r->value])->values(),
            ];
        }
        if ($user->can('purchases.view')) {
            $data['purchases'] = ['payables' => (float) Invoice::ofKind(InvoiceKind::Supplier)->open()->sum(DB::raw('total - amount_paid'))];
        }
        if ($user->can('finance.view')) {
            $data['treasury'] = [
                'balance' => TreasuryAccount::where('is_active', true)->where('currency', $company->currency)->get()->sum(fn ($a) => $a->balance()),
            ];
        }

        return response()->json(['data' => $data]);
    }
}
