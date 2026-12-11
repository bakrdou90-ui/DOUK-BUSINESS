<?php

namespace App\Actions\Finance;

use App\Enums\PayslipStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\Payslip;
use App\Models\TreasuryAccount;
use App\Services\Accounting\AutoPosting;
use Illuminate\Support\Facades\DB;

/**
 * Annulation d'une opération : les factures réglées redeviennent dues ; un virement est annulé en entier.
 * Refusée si elle rendait une caisse négative.
 */
class CancelPayment
{
    public function __construct(
        private readonly RecordPayment $payments,
        private readonly AutoPosting $posting,
    ) {}

    public function __invoke(Payment $payment): void
    {
        if ($payment->isCancelled()) {
            throw new BusinessRuleException('Cette opération est déjà annulée.');
        }

        DB::transaction(function () use ($payment) {
            $legs = collect([$payment, $payment->transferPayment])->filter();

            foreach ($legs as $leg) {
                if ($leg->kind->isIncoming()) {
                    // Annuler une entrée retire de l'argent du compte.
                    $account = TreasuryAccount::whereKey($leg->treasury_account_id)->lockForUpdate()->firstOrFail();
                    $this->payments->assertEnoughFunds($account, (float) $leg->amount);
                }
            }

            foreach ($legs as $leg) {
                $leg->update(['status' => Payment::STATUS_CANCELLED, 'cancelled_at' => now(), 'cancelled_by' => auth()->id()]);
                foreach ($leg->allocations()->with('invoice')->get() as $allocation) {
                    InvoiceBalance::refresh($allocation->invoice);
                }
                $this->posting->cancel($leg);
                // Salaire : le bulletin redevient « validé, à payer ».
                Payslip::where('payment_id', $leg->id)->update(['status' => PayslipStatus::Validated, 'payment_id' => null, 'paid_at' => null]);
            }
        });
    }
}
