<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Support\CurrentCompany;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Détermine l'entreprise active :
 * - web : entreprise choisie par l'utilisateur (users.current_company_id) ;
 * - API : en-tête « X-Company-Id ».
 * Sans entreprise accessible, l'utilisateur est redirigé vers la liste des entreprises.
 */
class SetCurrentCompany
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->current->set(null);
        $user = $request->user();
        $isApi = $request->is('api/*');

        if ($isApi) {
            $company = Company::find($request->header('X-Company-Id'));

            if (! $user->canAccessCompany($company)) {
                return response()->json(['message' => 'En-tête X-Company-Id manquant ou entreprise non autorisée.'], 403);
            }
        } else {
            $company = $user->currentCompany;

            if (! $user->canAccessCompany($company)) {
                $company = $user->accessibleCompanies()->first();

                if (! $company) {
                    return redirect()->route('companies.index')
                        ->with('error', 'Aucune entreprise active n\'est associée à votre compte.');
                }

                $user->switchCompany($company);
            }
        }

        $this->current->set($company);
        View::share('currentCompany', $company);

        return $next($request);
    }
}
