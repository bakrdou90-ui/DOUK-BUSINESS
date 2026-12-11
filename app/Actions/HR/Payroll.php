<?php

namespace App\Actions\HR;

use App\Actions\Finance\RecordPayment;
use App\Enums\PaymentKind;
use App\Enums\PayslipStatus;
use App\Enums\SequenceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Employee;
use App\Models\Payment;
use App\Models\PayrollContribution;
use App\Models\Payslip;
use App\Models\TreasuryAccount;
use App\Services\Accounting\AutoPosting;
use App\Services\SequenceService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Paie : préparation des bulletins (calcul des cotisations paramétrées), validation (numéro + écriture de paie),
 * paiement (décaissement depuis un compte de trésorerie + écriture), annulation (contre-passation).
 */
class Payroll
{
    public function __construct(
        private readonly SequenceService $sequences,
        private readonly AutoPosting $posting,
        private readonly RecordPayment $payments,
    ) {}

    /**
     * Calcul d'un bulletin.
     *
     * @param  array{base_salary: float|string, overtime?: float|string|null, bonuses?: float|string|null, allowances?: float|string|null, advances?: float|string|null}  $input
     * @param  Collection<int, PayrollContribution>|null  $contributions
     * @return array<string, mixed>
     */
    public function compute(array $input, ?Collection $contributions = null): array
    {
        $contributions ??= PayrollContribution::where('is_active', true)->orderBy('id')->get();
        $base = round((float) $input['base_salary'], 2);
        $overtime = round((float) ($input['overtime'] ?? 0), 2);
        $bonuses = round((float) ($input['bonuses'] ?? 0), 2);
        $allowances = round((float) ($input['allowances'] ?? 0), 2);
        $advances = round((float) ($input['advances'] ?? 0), 2);
        $gross = round($base + $overtime + $bonuses, 2);

        $details = $contributions->map(function (PayrollContribution $c) use ($gross) {
            $assiette = $c->ceiling !== null && (float) $c->ceiling > 0 ? min($gross, (float) $c->ceiling) : $gross;

            return [
                'name' => $c->name, 'kind' => $c->kind, 'base' => $assiette,
                'employee_rate' => (float) $c->employee_rate, 'employer_rate' => (float) $c->employer_rate,
                'employee' => round($assiette * (float) $c->employee_rate / 100), 'employer' => round($assiette * (float) $c->employer_rate / 100),
            ];
        })->filter(fn ($d) => $d['employee'] > 0 || $d['employer'] > 0)->values();

        $employeeSocial = (float) $details->where('kind', 'social')->sum('employee');
        $tax = (float) $details->where('kind', 'tax')->sum('employee');
        $net = round($gross + $allowances - $employeeSocial - $tax - $advances, 2);
        if ($net < 0) {
            throw new BusinessRuleException('Le net à payer serait négatif : vérifiez les avances et retenues.', 'advances');
        }

        return [
            'base_salary' => $base, 'overtime' => $overtime, 'bonuses' => $bonuses, 'allowances' => $allowances, 'advances' => $advances,
            'gross' => $gross, 'employee_contributions' => $employeeSocial, 'income_tax' => $tax,
            'employer_contributions' => (float) $details->sum('employer'), 'net_pay' => $net, 'details' => $details->all(),
        ];
    }

    /** Bulletin brouillon d'un employé pour un mois (un seul bulletin actif par mois). */
    public function prepare(Employee $employee, string $period, array $input = []): Payslip
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw new BusinessRuleException('Période invalide (format AAAA-MM).', 'period');
        }
        PayrollContribution::ensureDefaults($employee->company_id);

        return DB::transaction(function () use ($employee, $period, $input) {
            Employee::whereKey($employee->id)->lockForUpdate()->first();
            if ($employee->payslips()->where('period', $period)->where('status', '!=', PayslipStatus::Cancelled)->exists()) {
                throw new BusinessRuleException("{$employee->fullName()} a déjà un bulletin pour cette période.", 'period');
            }

            return Payslip::create([
                'employee_id' => $employee->id, 'period' => $period, 'status' => PayslipStatus::Draft, 'user_id' => auth()->id(),
                ...$this->compute(['base_salary' => $input['base_salary'] ?? $employee->base_salary, ...$input]),
                'notes' => $input['notes'] ?? null,
            ]);
        });
    }

    /**
     * Bulletins brouillons pour tous les employés actifs qui n'en ont pas encore pour ce mois.
     *
     * @return int nombre de bulletins créés
     */
    public function prepareAll(string $period): int
    {
        $count = 0;
        $employees = Employee::where('is_active', true)->where('base_salary', '>', 0)
            ->whereDoesntHave('payslips', fn ($q) => $q->where('period', $period)->where('status', '!=', PayslipStatus::Cancelled))->get();
        foreach ($employees as $employee) {
            $this->prepare($employee, $period);
            $count++;
        }

        return $count;
    }

    public function update(Payslip $payslip, array $input): Payslip
    {
        if ($payslip->status !== PayslipStatus::Draft) {
            throw new BusinessRuleException('Seul un bulletin brouillon peut être modifié.');
        }
        $payslip->update([...$this->compute($input), 'notes' => $input['notes'] ?? $payslip->notes]);

        return $payslip;
    }

    public function confirm(Payslip $payslip): Payslip
    {
        if ($payslip->status !== PayslipStatus::Draft) {
            throw new BusinessRuleException('Ce bulletin est déjà validé.');
        }

        return DB::transaction(function () use ($payslip) {
            $payslip->update([
                'status' => PayslipStatus::Validated, 'validated_at' => now(),
                'number' => $this->sequences->next($payslip->company_id, SequenceType::Payslip, $payslip->periodStart()),
            ]);
            $this->posting->payslip($payslip);

            return $payslip;
        });
    }

    public function pay(Payslip $payslip, TreasuryAccount $account, string $date, ?string $method = null, ?string $reference = null): Payment
    {
        if ($payslip->status !== PayslipStatus::Validated) {
            throw new BusinessRuleException('Validez le bulletin avant de le payer (ou il est déjà payé).');
        }

        return DB::transaction(function () use ($payslip, $account, $date, $method, $reference) {
            $account = TreasuryAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();
            try {
                $this->payments->assertAccountUsable($account);
                $rate = $this->payments->rate($account->currency, $date);
                $amount = round((float) $payslip->net_pay / $rate, 2);
                $this->payments->assertEnoughFunds($account, $amount);
            } catch (BusinessRuleException $e) {
                throw new BusinessRuleException($e->getMessage(), 'treasury_account_id'); // erreur affichée sous le choix du compte
            }
            $payslip->loadMissing('employee');

            $payment = Payment::create([
                'number' => $this->sequences->next($payslip->company_id, PaymentKind::SalaryPayment->sequence(), new \DateTimeImmutable($date)),
                'kind' => PaymentKind::SalaryPayment, 'treasury_account_id' => $account->id, 'employee_id' => $payslip->employee_id,
                'user_id' => auth()->id(), 'paid_on' => $date, 'method' => $method, 'amount' => $amount, 'currency' => $account->currency,
                'exchange_rate' => $rate, 'amount_company' => (float) $payslip->net_pay, 'payee' => $payslip->employee->fullName(),
                'reference' => $reference ?: $payslip->number, 'notes' => "Salaire {$payslip->periodLabel()}",
            ]);
            $this->posting->payment($payment);
            $payslip->update(['status' => PayslipStatus::Paid, 'paid_at' => now(), 'payment_id' => $payment->id]);

            return $payment;
        });
    }

    public function cancel(Payslip $payslip): void
    {
        match ($payslip->status) {
            PayslipStatus::Draft => $payslip->delete(),
            PayslipStatus::Validated => DB::transaction(function () use ($payslip) {
                $this->posting->cancel($payslip);
                $payslip->update(['status' => PayslipStatus::Cancelled]);
            }),
            default => throw new BusinessRuleException('Un bulletin payé ne s\'annule pas : annulez d\'abord le paiement dans la trésorerie.'),
        };
    }
}
