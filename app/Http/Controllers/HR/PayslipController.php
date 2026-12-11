<?php

namespace App\Http\Controllers\HR;

use App\Actions\HR\Payroll;
use App\Enums\PaymentMethod;
use App\Enums\PayslipStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\HR\PayrollPeriodRequest;
use App\Http\Requests\HR\PayslipPaymentRequest;
use App\Http\Requests\HR\PayslipRequest;
use App\Models\Payment;
use App\Models\Payslip;
use App\Models\TreasuryAccount;
use App\Support\Csv;
use App\Support\CurrentCompany;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Paie mensuelle : préparation des bulletins, modification, validation, paiement, impression.
 */
class PayslipController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payslip::class);
        $period = $this->period($request);
        $payslips = Payslip::with('employee')->where('period', $period)->get()
            ->sortBy(fn ($p) => [$p->status === PayslipStatus::Cancelled ? 1 : 0, $p->employee->last_name])->values();
        $active = $payslips->where('status', '!=', PayslipStatus::Cancelled);

        return view('hr.payslips.index', [
            'period' => $period,
            'periodLabel' => ucfirst(Carbon::createFromFormat('Y-m-d', $period.'-01')->locale('fr')->translatedFormat('F Y')),
            'payslips' => $payslips,
            'totals' => [
                'gross' => $active->sum('gross'), 'net' => $active->sum('net_pay'),
                'employer' => $active->sum('employer_contributions'), 'cost' => $active->sum(fn ($p) => $p->employerCost()),
                'to_pay' => $active->where('status', PayslipStatus::Validated)->sum('net_pay'),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Payslip::class);
        $period = $this->period($request);

        return Csv::download("livre-de-paie-{$period}.csv",
            ['N°', 'Matricule', 'Employé', 'Statut', 'Salaire de base', 'Heures sup.', 'Primes', 'Brut', 'Cotisations salariales', 'Impôt', 'Indemnités', 'Avances', 'Net à payer', 'Charges patronales', 'Coût employeur'],
            Payslip::with('employee')->where('period', $period)->orderBy('id')->get()->map(fn (Payslip $p) => [
                $p->number, $p->employee->code, $p->employee->fullName(), $p->status->label(), (float) $p->base_salary, (float) $p->overtime,
                (float) $p->bonuses, (float) $p->gross, (float) $p->employee_contributions, (float) $p->income_tax, (float) $p->allowances,
                (float) $p->advances, (float) $p->net_pay, (float) $p->employer_contributions, $p->employerCost(),
            ]));
    }

    public function generate(PayrollPeriodRequest $request, Payroll $payroll): RedirectResponse
    {
        $period = $request->validated('period');
        $count = $payroll->prepareAll($period);

        return redirect()->route('hr.payslips.index', ['period' => $period])
            ->with('status', $count ? "{$count} bulletin(s) préparé(s)." : 'Tous les employés actifs ont déjà un bulletin pour ce mois.');
    }

    public function show(Payslip $payslip): View
    {
        $this->authorize('view', $payslip);

        return view('hr.payslips.show', ['payslip' => $payslip->load(['employee', 'payment.account', 'user'])]);
    }

    public function print(Payslip $payslip): View
    {
        $this->authorize('view', $payslip);

        return view('hr.payslips.print', ['payslip' => $payslip->load('employee'), 'company' => app(CurrentCompany::class)->get()]);
    }

    public function edit(Payslip $payslip): View
    {
        $this->authorize('update', $payslip);
        abort_unless($payslip->status === PayslipStatus::Draft, 404);

        return view('hr.payslips.form', ['payslip' => $payslip->load('employee')]);
    }

    public function update(PayslipRequest $request, Payslip $payslip, Payroll $payroll): RedirectResponse
    {
        $payroll->update($payslip, $request->validated());

        return redirect()->route('hr.payslips.show', $payslip)->with('status', 'Bulletin recalculé.');
    }

    public function validatePayslip(Payslip $payslip, Payroll $payroll): RedirectResponse
    {
        $this->authorize('update', $payslip);
        $payroll->confirm($payslip);

        return back()->with('status', "Bulletin {$payslip->number} validé et comptabilisé.");
    }

    public function validateAll(PayrollPeriodRequest $request, Payroll $payroll): RedirectResponse
    {
        $period = $request->validated('period');
        $drafts = Payslip::with('employee')->where('period', $period)->where('status', PayslipStatus::Draft)->get();
        foreach ($drafts as $payslip) {
            $payroll->confirm($payslip);
        }

        return redirect()->route('hr.payslips.index', ['period' => $period])->with('status', "{$drafts->count()} bulletin(s) validé(s).");
    }

    public function payForm(Payslip $payslip): View
    {
        $this->authorize('update', $payslip);
        $this->authorize('create', Payment::class);

        return view('hr.payslips.pay', [
            'payslip' => $payslip->load('employee'),
            'accounts' => TreasuryAccount::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'methods' => collect(PaymentMethod::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all(),
            'today' => now(Format::timezone())->toDateString(),
        ]);
    }

    public function pay(PayslipPaymentRequest $request, Payslip $payslip, Payroll $payroll): RedirectResponse
    {
        $data = $request->validated();
        $payment = $payroll->pay($payslip, TreasuryAccount::findOrFail($data['treasury_account_id']), $data['paid_on'], $data['method'] ?? null, $data['reference'] ?? null);

        return redirect()->route('hr.payslips.show', $payslip)->with('status', "Salaire payé ({$payment->number}).");
    }

    public function cancel(Payslip $payslip, Payroll $payroll): RedirectResponse
    {
        $this->authorize('update', $payslip);
        $period = $payslip->period;
        $wasDraft = $payslip->status === PayslipStatus::Draft;
        $payroll->cancel($payslip);

        return $wasDraft
            ? redirect()->route('hr.payslips.index', ['period' => $period])->with('status', 'Bulletin brouillon supprimé.')
            : back()->with('status', 'Bulletin annulé ; l\'écriture de paie est contre-passée.');
    }

    private function period(Request $request): string
    {
        $period = (string) $request->query('period');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) ? $period : now(Format::timezone())->format('Y-m');
    }
}
