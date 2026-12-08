<?php

namespace App\Http\Controllers\Company;

use App\Actions\Company\CreateCompany;
use App\Enums\CompanyRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\CompanyRequest;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Company::class);
        $user = $request->user();

        $companies = ($user->isSuperAdmin() ? Company::query() : $user->companies()->wherePivot('is_active', true))
            ->when($request->filled('q'), fn ($q) => $q->where('companies.name', 'like', '%'.$request->string('q').'%'))
            ->withCount('users')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('companies.index', compact('companies'));
    }

    public function create(): View
    {
        $this->authorize('create', Company::class);

        return view('companies.form', ['company' => new Company(['currency' => config('douk.default_currency')])]);
    }

    public function store(CompanyRequest $request, CreateCompany $action): RedirectResponse
    {
        $company = $action->handle($request->safe()->except('owner_email'), $request->user(), $request->validated('owner_email'));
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
        $isSuperAdmin = $request->user()->isSuperAdmin();

        // Seul le super administrateur active/désactive une entreprise ou désigne un propriétaire.
        if (! $isSuperAdmin) {
            unset($data['is_active']);
        }

        $company->update($data);

        if ($isSuperAdmin && $request->filled('owner_email')) {
            $company->addMember(User::where('email', $request->validated('owner_email'))->firstOrFail(), CompanyRole::Owner);
        }

        return redirect()->route('companies.index')->with('status', 'Entreprise mise à jour.');
    }

    public function switch(Request $request, Company $company): RedirectResponse
    {
        abort_unless($request->user()->switchCompany($company), 403);

        return redirect()->route('dashboard')->with('status', "Entreprise active : {$company->name}");
    }
}
