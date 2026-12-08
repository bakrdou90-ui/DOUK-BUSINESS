<?php

namespace App\View\Composers;

use App\Models\Company;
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
     * @return array<string, list<array<string, mixed>>>
     */
    private function navigation(User $user, ?Company $company): array
    {
        $sections = [];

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
                    'is_active' => isset($item['active']) && Request::routeIs($item['active']),
                ], $visible);
            }
        }

        return $sections;
    }
}
