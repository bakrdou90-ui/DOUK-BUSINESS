<?php

namespace Database\Seeders;

use App\Actions\HR\ManageLeave;
use App\Actions\HR\Payroll;
use App\Models\Company;
use App\Models\Employee;
use App\Models\PayrollContribution;
use App\Models\TreasuryAccount;
use App\Services\Accounting\Ledger;
use App\Support\CurrentCompany;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Comptabilité et RH de démonstration (phase 7) pour « Douk Démo » : plan comptable, personnel, congés,
 * paie du mois précédent validée et payée. N'agit que si l'entreprise n'a encore aucun employé.
 */
class DemoHrSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('slug', 'douk-demo')->first();
        if (! $company) {
            return;
        }
        app(CurrentCompany::class)->set($company);
        app(Ledger::class)->setUp($company);
        PayrollContribution::ensureDefaults($company->id);

        if (Employee::withTrashed()->exists()) {
            $this->command?->info('Le personnel de démonstration existe déjà.');

            return;
        }

        DB::transaction(fn () => $this->seed($company));
    }

    private function seed(Company $company): void
    {
        $hired = now()->subYears(2)->startOfMonth()->toDateString();
        $people = [
            ['first_name' => 'Aminata', 'last_name' => 'Diop', 'job_title' => 'Gérante', 'department' => 'Direction', 'base_salary' => 450000, 'hired_on' => $hired],
            ['first_name' => 'Moussa', 'last_name' => 'Ndiaye', 'job_title' => 'Comptable', 'department' => 'Administration', 'base_salary' => 300000, 'hired_on' => $hired],
            ['first_name' => 'Fatou', 'last_name' => 'Sow', 'job_title' => 'Vendeuse', 'department' => 'Boutique', 'base_salary' => 150000, 'hired_on' => now()->subMonths(8)->startOfMonth()->toDateString()],
            ['first_name' => 'Ibrahima', 'last_name' => 'Fall', 'job_title' => 'Magasinier', 'department' => 'Logistique', 'base_salary' => 130000, 'contract_type' => 'cdd', 'hired_on' => now()->subMonths(5)->startOfMonth()->toDateString()],
        ];
        $employees = collect($people)->map(fn ($p) => Employee::create($p + ['phone' => '77 '.random_int(100, 999).' '.random_int(10, 99).' '.random_int(10, 99)]));

        // Congés : un approuvé, un en attente
        $leave = app(ManageLeave::class);
        $approved = $leave->request(['employee_id' => $employees[2]->id, 'type' => 'paid',
            'starts_on' => now()->addWeeks(2)->startOfWeek()->toDateString(), 'ends_on' => now()->addWeeks(2)->startOfWeek()->addDays(4)->toDateString(), 'reason' => 'Congés annuels']);
        $leave->approve($approved);
        $leave->request(['employee_id' => $employees[3]->id, 'type' => 'family',
            'starts_on' => now()->addWeek()->startOfWeek()->addDays(4)->toDateString(), 'ends_on' => now()->addWeek()->startOfWeek()->addDays(4)->toDateString(), 'reason' => 'Mariage d\'un proche']);

        // Paie du mois précédent : validée et payée par la banque ; mois en cours : brouillons
        $payroll = app(Payroll::class);
        $previous = now()->subMonthNoOverflow()->format('Y-m');
        $payroll->prepareAll($previous);
        $bank = TreasuryAccount::where('type', 'bank')->where('currency', $company->currency)->orderBy('id')->first()
            ?? TreasuryAccount::orderBy('id')->first();
        foreach ($employees as $employee) {
            $payslip = $employee->payslips()->where('period', $previous)->first();
            if ($employee->is($employees[0])) {
                $payslip = $payroll->update($payslip, ['base_salary' => $payslip->base_salary, 'bonuses' => 50000, 'allowances' => 25000]);
            }
            $payroll->confirm($payslip);
            if ($bank) {
                $payroll->pay($payslip, $bank, now()->startOfMonth()->toDateString(), 'bank_transfer');
            }
        }
        $payroll->prepareAll(now()->format('Y-m'));
    }
}
