<?php

namespace Tests\Feature\HR;

use App\Enums\CompanyRole;
use App\Enums\PayslipStatus;
use App\Models\Company;
use App\Models\Employee;
use App\Models\JournalLine;
use App\Models\LeaveRequest;
use App\Models\Payment;
use App\Models\PayrollContribution;
use App\Models\Payslip;
use App\Models\TreasuryAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HumanResourcesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, float> */
    private function balances(): array
    {
        return JournalLine::with('account')->get()->groupBy(fn ($l) => $l->account->code)
            ->map(fn ($lines) => round($lines->sum('debit') - $lines->sum('credit'), 2))->all();
    }

    private function employeeData(array $overrides = []): array
    {
        return array_merge(['first_name' => 'Awa', 'last_name' => 'Ba', 'job_title' => 'Caissière', 'contract_type' => 'cdi',
            'hired_on' => now()->subYear()->toDateString(), 'base_salary' => '200 000', 'leave_days_per_month' => '2', 'is_active' => '1'], $overrides);
    }

    public function test_employee_crud_and_pages(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        foreach (['/hr/employees', '/hr/employees/create', '/hr/leaves', '/hr/leaves/create', '/hr/payroll', '/hr/payroll?period=2026-13', '/hr/settings', '/hr/employees/export', '/hr/payroll/export'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->post('/hr/employees', $this->employeeData(['base_salary' => '-5']))->assertSessionHasErrors('base_salary');
        $this->post('/hr/employees', $this->employeeData())->assertSessionHasNoErrors();
        $employee = Employee::firstOrFail();
        $this->assertSame('EMP-00001', $employee->code);
        $this->assertEquals(200000, (float) $employee->base_salary);

        $this->get("/hr/employees/{$employee->id}")->assertOk()->assertSee('Awa Ba');
        $this->get("/hr/employees/{$employee->id}/edit")->assertOk();
        $this->put("/hr/employees/{$employee->id}", $this->employeeData(['job_title' => 'Cheffe de caisse']))->assertSessionHasNoErrors();
        $this->assertSame('Cheffe de caisse', $employee->fresh()->job_title);
        $this->get('/hr/employees?q=Cheffe')->assertSee('Awa Ba');

        $this->delete("/hr/employees/{$employee->id}")->assertRedirect('/hr/employees');
        $this->assertSoftDeleted($employee);
    }

    public function test_leave_requests_check_balance_and_overlaps(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $this->post('/hr/employees', $this->employeeData(['hired_on' => now()->subMonths(3)->toDateString()]));
        $employee = Employee::firstOrFail();
        $this->assertEquals(6.0, $employee->leaveBalance());

        // Lundi 7 → samedi 12 décembre 2026 = 6 jours ouvrables (dimanche exclu)
        $this->post('/hr/leaves', ['employee_id' => $employee->id, 'type' => 'paid', 'starts_on' => '2026-12-07', 'ends_on' => '2026-12-13'])->assertSessionHasNoErrors();
        $leave = LeaveRequest::firstOrFail();
        $this->assertEquals(6.0, (float) $leave->days);

        $this->post('/hr/leaves', ['employee_id' => $employee->id, 'type' => 'sick', 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-11'])->assertSessionHasErrors('starts_on');

        $this->post("/hr/leaves/{$leave->id}/approve")->assertSessionMissing('error');
        $this->assertEquals(0.0, $employee->fresh()->leaveBalance());

        // Solde épuisé : un nouveau congé payé est refusé à l'approbation
        $this->post('/hr/leaves', ['employee_id' => $employee->id, 'type' => 'paid', 'starts_on' => '2026-12-21', 'ends_on' => '2026-12-21'])->assertSessionHasNoErrors();
        $second = LeaveRequest::latest('id')->first();
        $this->post("/hr/leaves/{$second->id}/approve")->assertSessionHas('error');
        $this->post("/hr/leaves/{$second->id}/reject", ['decision_note' => 'Solde insuffisant'])->assertSessionMissing('error');
        $this->assertSame('rejected', $second->fresh()->status->value);

        $this->post("/hr/leaves/{$leave->id}/cancel");
        $this->assertEquals(6.0, $employee->fresh()->leaveBalance());
        $this->get('/hr/leaves?status=rejected')->assertOk()->assertSee('Solde insuffisant');
    }

    public function test_payroll_cycle_posts_entries_and_pays_from_treasury(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $this->post('/hr/employees', $this->employeeData());
        $employee = Employee::firstOrFail();
        $this->get('/hr/settings')->assertOk()->assertSee('IPRES');

        $this->post('/hr/payroll/generate', ['period' => '2026-11'])->assertSessionHasNoErrors();
        $this->post('/hr/payroll/generate', ['period' => '2026-11'])->assertSessionHas('status');
        $this->assertSame(1, Payslip::count());
        $payslip = Payslip::firstOrFail();

        // Brut 200 000 : IPRES 5,6 % salarié / 8,4 % patronal ; CSS 7 % + 1 % plafonnés à 63 000 ; CFCE 3 %
        $this->assertEquals(200000.0, (float) $payslip->gross);
        $this->assertEquals(11200.0, (float) $payslip->employee_contributions);
        $this->assertEquals(16800 + 4410 + 630 + 6000, (float) $payslip->employer_contributions);
        $this->assertEquals(188800.0, (float) $payslip->net_pay);

        $this->get("/hr/payroll/{$payslip->id}/edit")->assertOk();
        $this->put("/hr/payroll/{$payslip->id}", ['base_salary' => '200000', 'bonuses' => '20 000', 'allowances' => '15000', 'advances' => '10000'])->assertSessionHasNoErrors();
        $payslip->refresh();
        $this->assertEquals(220000.0, (float) $payslip->gross);
        $this->assertEquals(220000 - 12320 + 15000 - 10000, (float) $payslip->net_pay);
        $this->put("/hr/payroll/{$payslip->id}", ['base_salary' => '1000', 'advances' => '50000'])->assertSessionHasErrors('advances');

        $this->post("/hr/payroll/{$payslip->id}/validate")->assertSessionMissing('error');
        $payslip->refresh();
        $this->assertSame(PayslipStatus::Validated, $payslip->status);
        $this->assertSame('BP-2026-00001', $payslip->number);
        $b = $this->balances();
        $this->assertEquals(235000.0, $b['661']);
        $this->assertEquals(-(float) $payslip->net_pay, $b['422']);
        $this->assertEquals(-10000.0, $b['421']);
        $this->put("/hr/payroll/{$payslip->id}", ['base_salary' => '1'])->assertSessionHas('error');

        // Paiement depuis la caisse : fonds insuffisants puis OK
        $cash = TreasuryAccount::firstOrFail();
        $this->get("/hr/payroll/{$payslip->id}/pay")->assertOk();
        $this->post("/hr/payroll/{$payslip->id}/pay", ['treasury_account_id' => $cash->id, 'paid_on' => '2026-12-01', 'method' => 'cash'])->assertSessionHasErrors('treasury_account_id');
        $cash->update(['opening_balance' => 1000000]);
        $this->post("/hr/payroll/{$payslip->id}/pay", ['treasury_account_id' => $cash->id, 'paid_on' => '2026-12-01', 'method' => 'cash'])->assertSessionMissing('error');
        $payslip->refresh();
        $this->assertSame(PayslipStatus::Paid, $payslip->status);
        $payment = Payment::firstOrFail();
        $this->assertSame('salary_payment', $payment->kind->value);
        $this->assertSame($employee->id, $payment->employee_id);
        $this->assertEquals(1000000 - (float) $payslip->net_pay, $cash->fresh()->balance());
        $this->assertEquals(0.0, $this->balances()['422']);
        $this->get("/hr/payroll/{$payslip->id}")->assertOk()->assertSee($payment->number);
        $this->get("/hr/payroll/{$payslip->id}/print")->assertOk()->assertSee('Bulletin de paie');
        $this->get('/finance/payments')->assertOk()->assertSee('Awa Ba');
        $this->post("/hr/payroll/{$payslip->id}/cancel")->assertSessionHas('error');

        // Annuler le paiement remet le bulletin « à payer »
        $this->post("/finance/payments/{$payment->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame(PayslipStatus::Validated, $payslip->fresh()->status);
        $this->post("/hr/payroll/{$payslip->id}/cancel")->assertSessionMissing('error');
        $this->assertSame(PayslipStatus::Cancelled, $payslip->fresh()->status);
        $this->assertEquals([], array_filter($this->balances()));

        // Nouveau bulletin possible pour le même mois après annulation
        $this->post('/hr/payroll/generate', ['period' => '2026-11']);
        $this->assertSame(2, Payslip::count());
        $this->post('/hr/payroll/validate-all', ['period' => '2026-11'])->assertSessionHasNoErrors();
        $this->assertSame(1, Payslip::where('status', 'validated')->count());
    }

    public function test_contribution_settings(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $this->get('/hr/settings')->assertOk();
        $ipres = PayrollContribution::where('name', 'like', 'IPRES — régime général')->firstOrFail();
        $data = PayrollContribution::all()->mapWithKeys(fn ($c) => [$c->id => ['name' => $c->name, 'kind' => $c->kind,
            'employee_rate' => (string) $c->employee_rate, 'employer_rate' => (string) $c->employer_rate, 'ceiling' => $c->ceiling, 'is_active' => $c->is_active ? '1' : '0']])->all();
        $data[$ipres->id]['employee_rate'] = '6,0';
        $this->put('/hr/settings', ['contributions' => $data, 'new' => ['name' => 'Mutuelle', 'kind' => 'social', 'employee_rate' => '1', 'employer_rate' => '1,5']])
            ->assertSessionHasNoErrors();
        $this->assertEquals(6.0, (float) $ipres->fresh()->employee_rate);
        $this->assertSame(1, PayrollContribution::where('name', 'Mutuelle')->count());
    }

    public function test_permissions_and_isolation(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $this->post('/hr/employees', $this->employeeData());
        $employee = Employee::firstOrFail();

        $this->actingAsMember(CompanyRole::Seller, $company);
        $this->get('/hr/employees')->assertForbidden();
        $this->get('/hr/payroll')->assertForbidden();

        $this->actingAsMember(CompanyRole::Accountant, $company);
        $this->get('/hr/payroll')->assertOk();
        $this->post('/hr/payroll/generate', ['period' => '2026-11'])->assertForbidden();
        $this->post('/hr/employees', $this->employeeData())->assertForbidden();

        $this->actingAsMember(CompanyRole::Owner, Company::factory()->create());
        $this->get("/hr/employees/{$employee->id}")->assertNotFound();
        $this->post('/hr/leaves', ['employee_id' => $employee->id, 'type' => 'paid', 'starts_on' => '2026-12-07', 'ends_on' => '2026-12-08'])->assertSessionHasErrors('employee_id');
    }
}
