<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CompanyController extends Controller
{
    /** Entreprises accessibles : l'application mobile envoie ensuite l'id dans « X-Company-Id ». */
    public function index(Request $request): AnonymousResourceCollection
    {
        return CompanyResource::collection($request->user()->accessibleCompanies()->get());
    }
}
