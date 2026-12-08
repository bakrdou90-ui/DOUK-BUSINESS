<?php

namespace App\Http\Controllers\Company;

use App\Enums\CompanyRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\CompanyRequest;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = $user->isSuperAdmin()
            ? Company::query()->orderBy('name')
            : $user->companies()->wherePivot('is_active', true)->orderBy('name');

        $companies = $query
            ->when($request->filled('q'), fn ($q) => $q->where('companies.name', 'like', '%'.$request->string('q').'%'))
            ->withCount('users')
            ->paginate(15)
            ->withQueryString();

        return view('companies.index', compact('companies'));
    }

    public function create(): View
    {
        $this->authorize('create', Company::class);

        return view('companies.form', ['company' => new Company(['currency' => config('douk.default_currency'), 'is_active' => true])]);
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        $company = DB::transaction(function () use ($request) {
            $company = new Company($request->safe()->except('owner_email'));
            $company->created_by = $request->user()->id;
            $company->save();

            if ($request->filled('owner_email')) {
                $company->addMember(User::where('email', $request->owner_email)->firstOrFail(), CompanyRole::Owner);
            }

            return $company;
        });

        $request->user()->switchCompany($company);

        return redirect()->route('companies.index')->with('status', "L'entreprise « {$company->name} » a été créée.");
    }

    public function edit(Company $company): View
    {
        $this->authorize('update', $company);

        return view('companies.form', compact('company'));
    }

    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $data = $request->safe()->except('owner_email');

        // Seul le super administrateur peut activer ou désactiver une entreprise.
        if (! $request->user()->isSuperAdmin()) {
            unset($data['is_active']);
        }

        $company->update($data);

        if ($request->filled('owner_email') && $request->user()->isSuperAdmin()) {
            $company->addMember(User::where('email', $request->owner_email)->firstOrFail(), CompanyRole::Owner);
        }

        return redirect()->route('companies.index')->with('status', 'Entreprise mise à jour.');
    }

    public function switch(Request $request, Company $company): RedirectResponse
    {
        abort_unless($request->user()->switchCompany($company), 403);

        return redirect()->route('dashboard')->with('status', "Entreprise active : {$company->name}");
    }
}
