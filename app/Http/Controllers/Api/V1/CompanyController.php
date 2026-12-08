<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    /** Entreprises accessibles : l'application mobile envoie ensuite l'id dans « X-Company-Id ». */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $companies = $user->accessibleCompanies()->get()->map(fn ($company) => [
            'id' => $company->id,
            'name' => $company->name,
            'currency' => $company->currency,
            'role' => $user->isSuperAdmin() ? 'super_admin' : $user->roleIn($company)?->value,
        ]);

        return response()->json(['data' => $companies]);
    }
}
