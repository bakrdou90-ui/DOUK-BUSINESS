<?php

namespace App\Actions\Finance;

use App\Enums\PaymentKind;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\TreasuryAccount;
use App\Services\Accounting\AutoPosting;
use App\Services\SequenceService;
use App\Support\CurrentCompany;
use Illuminate\Support\Facades\DB;

/**
 * Virement entre deux comptes (ex. versement de la caisse à la banque) : deux opérations liées, un même numéro VIR.
 * Entre devises différentes, le montant reçu est saisi (ou déduit des taux de change).
 */
class TransferFunds
{
    public function __construct(
        private readonly RecordPayment $payments,
        private readonly SequenceService $sequences,
        private readonly CurrentCompany $company,
        private readonly AutoPosting $posting,
    ) {}

    /**
     * @param  array{from_account_id: int, to_account_id: int, paid_on: string, amount: float|string, amount_received?: float|string|null, reference?: ?string, notes?: ?string}  $data
     * @return array{0: Payment, 1: Payment}
     */
    public function __invoke(array $data): array
    {
        if ((int) $data['from_account_id'] === (int) $data['to_account_id']) {
            throw new BusinessRuleException('Choisissez deux comptes différents.', 'to_account_id');
        }

        return DB::transaction(function () use ($data) {
            $accounts = TreasuryAccount::whereKey([$data['from_account_id'], $data['to_account_id']])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $from = $accounts->get((int) $data['from_account_id']);
            $to = $accounts->get((int) $data['to_account_id']);
            $this->payments->assertAccountUsable($from);
            $this->payments->assertAccountUsable($to);

            $amount = round((float) $data['amount'], 2);
            $this->payments->assertEnoughFunds($from, $amount);

            $fromRate = $this->payments->rate($from->currency, $data['paid_on'], $data['from_rate'] ?? null);
            $valueCompany = round($amount * $fromRate, 2);

            if ($from->currency === $to->currency) {
                $received = $amount;
                $toRate = $fromRate;
            } elseif (! empty($data['amount_received']) && (float) $data['amount_received'] > 0) {
                $received = round((float) $data['amount_received'], 2);
                $toRate = round($valueCompany / $received, 6);
            } else {
                $toRate = $this->payments->rate($to->currency, $data['paid_on']);
                $received = round($valueCompany / $toRate, 2);
            }

            $number = $this->sequences->next($this->company->id(), PaymentKind::TransferOut->sequence(), new \DateTimeImmutable($data['paid_on']));
            $common = [
                'number' => $number, 'user_id' => auth()->id(), 'paid_on' => $data['paid_on'], 'method' => 'bank_transfer',
                'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null, 'amount_company' => $valueCompany,
            ];

            $out = Payment::create([...$common, 'number' => $number.'-E', 'kind' => PaymentKind::TransferOut, 'treasury_account_id' => $from->id,
                'amount' => $amount, 'currency' => $from->currency, 'exchange_rate' => $fromRate, 'payee' => $to->name]);
            $in = Payment::create([...$common, 'number' => $number.'-R', 'kind' => PaymentKind::TransferIn, 'treasury_account_id' => $to->id,
                'amount' => $received, 'currency' => $to->currency, 'exchange_rate' => $toRate, 'payee' => $from->name,
                'transfer_payment_id' => $out->id]);
            $out->update(['transfer_payment_id' => $in->id]);
            $this->posting->payment($out->fresh());

            return [$out, $in];
        });
    }
}
