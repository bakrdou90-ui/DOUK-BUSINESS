<?php

namespace App\Http\Controllers\HR;

use App\Enums\ContractType;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\HR\EmployeeRequest;
use App\Models\Employee;
use App\Support\Csv;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fiches du personnel.
 */
class EmployeeController extends Controller
{
    private function query(Request $request): Builder
    {
        $term = trim((string) $request->query('q'));

        return Employee::query()
            ->when($term !== '', fn ($q) => $q->search($term))
            ->when($request->query('department'), fn ($q, $d) => $q->where('department', $d))
            ->when($request->query('filter') !== 'all', fn ($q) => $q->where('is_active', $request->query('filter') !== 'inactive'))
            ->orderBy('last_name')->orderBy('first_name');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);

        return view('hr.employees.index', [
            'employees' => $this->query($request)->paginate($this->perPage($request))->withQueryString(),
            'departments' => Employee::whereNotNull('department')->distinct()->orderBy('department')->pluck('department'),
            'payroll' => (float) Employee::where('is_active', true)->sum('base_salary'),
            'headcount' => Employee::where('is_active', true)->count(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Employee::class);

        return Csv::download('personnel-'.now()->format('Y-m-d').'.csv',
            ['Matricule', 'Prénom', 'Nom', 'Poste', 'Service', 'Contrat', 'Embauche', 'Salaire de base', 'Téléphone', 'E-mail', 'N° sécurité sociale', 'Actif'],
            $this->query($request)->lazy(200)->map(fn (Employee $e) => [
                $e->code, $e->first_name, $e->last_name, $e->job_title, $e->department, $e->contract_type->label(),
                $e->hired_on?->format('d/m/Y'), (float) $e->base_salary, $e->phone, $e->email, $e->social_security_number, $e->is_active ? 'Oui' : 'Non',
            ]));
    }

    public function create(): View
    {
        $this->authorize('create', Employee::class);

        return view('hr.employees.form', ['employee' => new Employee(['hired_on' => now(Format::timezone())->toDateString()]), 'contracts' => $this->contracts()]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        $employee = Employee::create($request->validated());

        return redirect()->route('hr.employees.show', $employee)->with('status', "Fiche de {$employee->fullName()} créée (matricule {$employee->code}).");
    }

    public function show(Employee $employee): View
    {
        $this->authorize('view', $employee);

        return view('hr.employees.show', [
            'employee' => $employee,
            'leaveBalance' => $employee->leaveBalance(),
            'leaves' => $employee->leaveRequests()->latest('starts_on')->limit(20)->get(),
            'payslips' => $employee->payslips()->latest('period')->limit(24)->get(),
        ]);
    }

    public function edit(Employee $employee): View
    {
        $this->authorize('update', $employee);

        return view('hr.employees.form', ['employee' => $employee, 'contracts' => $this->contracts()]);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $employee->update($request->validated());

        return redirect()->route('hr.employees.show', $employee)->with('status', 'Fiche mise à jour.');
    }

    /** Suppression seulement sans historique : sinon, on désactive la fiche (date de sortie). */
    public function destroy(Employee $employee): RedirectResponse
    {
        $this->authorize('delete', $employee);
        if ($employee->payslips()->exists() || $employee->leaveRequests()->exists()) {
            throw new BusinessRuleException('Cet employé a des bulletins ou des congés : désactivez sa fiche (date de sortie) au lieu de la supprimer.');
        }
        $employee->delete();

        return redirect()->route('hr.employees.index')->with('status', 'Fiche supprimée.');
    }

    /** @return array<string, string> */
    private function contracts(): array
    {
        return collect(ContractType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
