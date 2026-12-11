<?php

namespace App\Actions\Finance;

use App\Enums\InvoiceKind;
use App\Enums\PaymentKind;
use App\Enums\TreasuryAccountType;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\ExchangeRate;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Supplier;
use App\Models\TransactionCategory;
use App\Models\TreasuryAccount;
use App\Services\Accounting\AutoPosting;
use App\Services\SequenceService;
use App\Support\CurrentCompany;
use App\Support\Format;
use Illuminate\Support\Facades\DB;

/**
 * Enregistrement d'une opération de trésorerie (hors virements) :
 * - règlement client / paiement fournisseur, imputé sur les factures (au choix, sinon les plus anciennes d'abord) ;
 * - recette ou dépense diverse, avec une catégorie.
 * Le montant est saisi dans la devise du compte ; la contre-valeur en monnaie de l'entreprise utilise le taux du jour.
 */
class RecordPayment
{
    public function __construct(
        private readonly SequenceService $sequences,
        private readonly CurrentCompany $company,
        private readonly AutoPosting $posting,
    ) {}

    /**
     * @param  array<string, mixed>  $data  données validées ; allocations : [invoice_id => montant] (facultatif)
     */
    public function __invoke(PaymentKind $kind, array $data): Payment
    {
        if (! in_array($kind, PaymentKind::entry(), true)) {
            throw new BusinessRuleException('Utilisez l\'écran « Virement » pour les transferts entre comptes.');
        }

        return DB::transaction(function () use ($kind, $data) {
            $account = TreasuryAccount::whereKey($data['treasury_account_id'])->lockForUpdate()->firstOrFail();
            $this->assertAccountUsable($account);

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw new BusinessRuleException('Le montant doit être supérieur à zéro.', 'amount');
            }
            $rate = $this->rate($account->currency, $data['paid_on'], $data['exchange_rate'] ?? null);
            $amountCompany = round($amount * $rate, 2);

            if (! $kind->isIncoming()) {
                $this->assertEnoughFunds($account, $amount);
            }

            $payment = Payment::create([
                'number' => $this->sequences->next($this->company->id(), $kind->sequence(), new \DateTimeImmutable($data['paid_on'])),
                'kind' => $kind,
                'treasury_account_id' => $account->id,
                'customer_id' => $kind === PaymentKind::CustomerPayment ? $data['customer_id'] : null,
                'supplier_id' => $kind === PaymentKind::SupplierPayment ? $data['supplier_id'] : null,
                'transaction_category_id' => $this->category($kind, $data),
                'user_id' => auth()->id(),
                'paid_on' => $data['paid_on'],
                'method' => $data['method'] ?? null,
                'amount' => $amount,
                'currency' => $account->currency,
                'exchange_rate' => $rate,
                'amount_company' => $amountCompany,
                'payee' => in_array($kind, [PaymentKind::Income, PaymentKind::Expense], true) ? ($data['payee'] ?? null) : null,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if (in_array($kind, [PaymentKind::CustomerPayment, PaymentKind::SupplierPayment], true)) {
                $this->allocate($payment, $kind, $amountCompany, $data['allocations'] ?? []);
            }

            $this->posting->payment($payment);

            return $payment;
        });
    }

    /** Taux de conversion vers la monnaie de l'entreprise. */
    public function rate(string $currency, string $date, mixed $given = null): float
    {
        if ($currency === $this->company->get()->currency) {
            return 1.0;
        }
        if ($given !== null && $given !== '' && (float) $given > 0) {
            return (float) $given;
        }

        return ExchangeRate::rateFor($currency, $date)
            ?? throw new BusinessRuleException("Aucun taux de change {$currency} connu à cette date : saisissez le taux.", 'exchange_rate');
    }

    public function assertAccountUsable(TreasuryAccount $account): void
    {
        if (! $account->is_active) {
            throw new BusinessRuleException('Ce compte est désactivé.', 'treasury_account_id');
        }
    }

    /** Une caisse ou un compte mobile money ne peut pas passer en négatif (un compte bancaire peut être à découvert). */
    public function assertEnoughFunds(TreasuryAccount $account, float $amount): void
    {
        if ($account->type === TreasuryAccountType::Bank) {
            return;
        }
        $balance = $account->balance();
        if ($amount > $balance + 0.004) {
            throw new BusinessRuleException(sprintf('Solde insuffisant dans « %s » : %s disponibles.', $account->name,
                Format::money($balance, $account->currency)), 'amount');
        }
    }

    private function category(PaymentKind $kind, array $data): ?int
    {
        if (! in_array($kind, [PaymentKind::Income, PaymentKind::Expense], true)) {
            return null;
        }
        $direction = $kind === PaymentKind::Income ? 'in' : 'out';
        $category = TransactionCategory::whereKey($data['transaction_category_id'] ?? 0)->where('direction', $direction)->first();

        return $category?->id ?? throw new BusinessRuleException('Choisissez une catégorie '.($direction === 'in' ? 'de recette' : 'de dépense').'.', 'transaction_category_id');
    }

    /**
     * @param  array<int|string, mixed>  $requested  invoice_id => montant (vide : imputation automatique)
     */
    private function allocate(Payment $payment, PaymentKind $kind, float $amount, array $requested): void
    {
        $customer = $kind === PaymentKind::CustomerPayment;
        $partnerId = $customer ? $payment->customer_id : $payment->supplier_id;
        $partner = $customer ? Customer::find($partnerId) : Supplier::find($partnerId);
        if (! $partner) {
            throw new BusinessRuleException('Choisissez le '.($customer ? 'client' : 'fournisseur').'.', $customer ? 'customer_id' : 'supplier_id');
        }

        $invoices = Invoice::ofKind($customer ? InvoiceKind::Customer : InvoiceKind::Supplier)
            ->where($customer ? 'customer_id' : 'supplier_id', $partnerId)
            ->open()->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('issued_on')->orderBy('id')
            ->lockForUpdate()->get()->keyBy('id');

        $requested = collect($requested)->map(fn ($v) => round((float) $v, 2))->filter(fn ($v) => $v > 0);
        $plan = [];

        if ($requested->isEmpty()) {
            $left = $amount;
            foreach ($invoices as $invoice) {
                if ($left <= 0) {
                    break;
                }
                $part = min($left, $invoice->balance());
                $plan[$invoice->id] = $part;
                $left = round($left - $part, 2);
            }
            if ($left > 0.009) {
                throw new BusinessRuleException(sprintf('Le montant dépasse ce qui reste dû par %s (%s).', $partner->name,
                    Format::money($invoices->sum(fn ($i) => $i->balance()))), 'amount');
            }
        } else {
            foreach ($requested as $invoiceId => $part) {
                $invoice = $invoices->get((int) $invoiceId)
                    ?? throw new BusinessRuleException('Facture introuvable ou déjà soldée.', "allocations.{$invoiceId}");
                if ($part > $invoice->balance() + 0.009) {
                    throw new BusinessRuleException(sprintf('%s : reste dû %s.', $invoice->number, Format::money($invoice->balance())), "allocations.{$invoiceId}");
                }
                $plan[$invoice->id] = $part;
            }
            if (abs(array_sum($plan) - $amount) > 0.009) {
                throw new BusinessRuleException(sprintf('La somme imputée (%s) doit être égale au montant du règlement (%s).',
                    Format::money(array_sum($plan)), Format::money($amount)), 'amount');
            }
        }

        foreach ($plan as $invoiceId => $part) {
            $payment->allocations()->create(['invoice_id' => $invoiceId, 'amount' => $part]);
            InvoiceBalance::refresh($invoices->get($invoiceId));
        }
    }
}
