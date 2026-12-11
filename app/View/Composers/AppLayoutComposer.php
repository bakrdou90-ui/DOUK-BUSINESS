<?php

namespace App\View\Composers;

use App\Enums\InvoiceKind;
use App\Enums\LeaveStatus;
use App\Enums\Permission;
use App\Enums\PurchaseStatus;
use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\LeaveRequest;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Support\Facades\Request;
use Illuminate\View\View;

/**
 * Prépare les données du gabarit principal (menu filtré par permissions, entreprise active,
 * liste des entreprises du sélecteur) : le gabarit ne fait plus de requêtes lui-même.
 */
class AppLayoutComposer
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function compose(View $view): void
    {
        /** @var User $user */
        $user = Request::user();
        $company = $this->current->get();

        // Pages hors entreprise (ex. liste des entreprises) : on affiche l'entreprise choisie.
        if (! $company && $user->canAccessCompany($user->currentCompany)) {
            $company = $user->currentCompany;
        }

        $view->with([
            'authUser' => $user,
            'layoutCompany' => $company,
            'layoutRole' => $company ? ($user->isSuperAdmin() ? 'Super administrateur' : $user->roleIn($company)?->label()) : null,
            'switchableCompanies' => $company ? $user->accessibleCompanies()->limit(50)->get(['companies.id', 'companies.name']) : collect(),
            'navigation' => $this->navigation($user, $company),
        ]);
    }

    /**
     * Compteurs du menu (une requête légère chacun, seulement si l'utilisateur y a accès).
     *
     * @return array<string, array{count: int, title: string}>
     */
    private function badges(User $user, ?Company $company): array
    {
        // Les compteurs ne sont calculés que dans l'entreprise active (requêtes filtrées par BelongsToCompany).
        if (! $company || ! $this->current->get()?->is($company)) {
            return [];
        }

        $badges = [];

        if ($user->hasPermission(Permission::StockView, $company)) {
            $low = Product::lowStock()->count();
            $badges['low_stock'] = ['count' => $low, 'title' => "{$low} produit(s) en stock bas"];
        }

        if ($user->hasPermission(Permission::SalesView, $company)) {
            $toDeliver = Sale::ofType(SaleType::Order)->whereIn('status', [SaleStatus::Confirmed, SaleStatus::PartiallyDelivered])->count();
            $badges['orders_to_deliver'] = ['count' => $toDeliver, 'title' => "{$toDeliver} commande(s) à livrer"];
            $overdue = Invoice::ofKind(InvoiceKind::Customer)->overdue()->count();
            $badges['invoices_overdue'] = ['count' => $overdue, 'title' => "{$overdue} facture(s) en retard de paiement"];
        }

        if ($user->hasPermission(Permission::PurchasesView, $company)) {
            $toReceive = PurchaseOrder::whereIn('status', [PurchaseStatus::Confirmed, PurchaseStatus::PartiallyReceived])->count();
            $badges['purchases_to_receive'] = ['count' => $toReceive, 'title' => "{$toReceive} commande(s) fournisseur à réceptionner"];
        }

        if ($user->hasPermission(Permission::HrView, $company)) {
            $pending = LeaveRequest::where('status', LeaveStatus::Pending)->count();
            $badges['leaves_pending'] = ['count' => $pending, 'title' => "{$pending} demande(s) de congé en attente"];
        }

        return $badges;
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function navigation(User $user, ?Company $company): array
    {
        $sections = [];
        $badges = $this->badges($user, $company);

        foreach (config('navigation') as $section => $items) {
            $visible = array_values(array_filter($items, function (array $item) use ($user, $company) {
                if (($item['super_admin'] ?? false) && ! $user->isSuperAdmin()) {
                    return false;
                }
                if ($item['route'] === null) {
                    return true; // module à venir, affiché comme « Bientôt »
                }
                if (($item['scope'] ?? 'company') === 'company' && ! $company) {
                    return false;
                }

                return ! isset($item['permission']) || $user->hasPermission($item['permission'], $company);
            }));

            if ($visible !== []) {
                $sections[$section] = array_map(fn (array $item) => $item + [
                    'is_active' => isset($item['active']) && Request::routeIs(...(array) $item['active']),
                    'count' => isset($item['badge']) ? ($badges[$item['badge']]['count'] ?? 0) : 0,
                    'count_title' => isset($item['badge']) ? ($badges[$item['badge']]['title'] ?? '') : '',
                ], $visible);
            }
        }

        return $sections;
    }
}
