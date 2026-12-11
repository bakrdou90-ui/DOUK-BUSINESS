<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\HR\ContributionsRequest;
use App\Models\PayrollContribution;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Paramètres de paie : cotisations sociales et retenues (taux salarial / patronal, plafond).
 */
class PayrollContributionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', PayrollContribution::class);
        PayrollContribution::ensureDefaults(app(CurrentCompany::class)->id());

        return view('hr.contributions.index', ['contributions' => PayrollContribution::orderBy('id')->get()]);
    }

    public function update(ContributionsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $existing = PayrollContribution::whereIn('id', array_keys($data['contributions'] ?? []))->get()->keyBy('id');
        foreach ($data['contributions'] ?? [] as $id => $values) {
            $existing->get($id)?->update($values);
        }
        if (! empty($data['new']['name'])) {
            PayrollContribution::create([...$data['new'], 'employee_rate' => $data['new']['employee_rate'] ?? 0, 'employer_rate' => $data['new']['employer_rate'] ?? 0, 'is_active' => true]);
        }

        return back()->with('status', 'Paramètres de paie enregistrés. Ils s\'appliquent aux prochains bulletins.');
    }
}
