<?php

namespace App\Services\Accounting;

use App\Enums\InvoiceKind;
use App\Enums\JournalType;
use App\Enums\PaymentKind;
use App\Enums\ProductType;
use App\Enums\TreasuryAccountType;
use App\Models\Company;
use App\Models\ExchangeRate;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\Payslip;
use App\Models\TreasuryAccount;
use App\Support\Syscohada as S;
use Illuminate\Database\Eloquent\Model;

/**
 * Écritures automatiques (SYSCOHADA) générées par les opérations de l'ERP :
 * factures et avoirs (VT / AC), règlements, dépenses et virements (CA / BQ), paie (PA).
 * Chaque document n'est comptabilisé qu'une fois ; son annulation passe une contre-passation.
 */
class AutoPosting
{
    public function __construct(private readonly Ledger $ledger) {}

    public function invoice(Invoice $invoice): ?JournalEntry
    {
        if ($this->alreadyPosted($invoice)) {
            return null;
        }
        $invoice->loadMissing(['lines.product', 'customer', 'supplier']);
        $partner = $invoice->partner();
        $goods = $services = 0.0;
        // Produits stockables → ventes / achats de marchandises ; services et lignes libres → services / autres achats.
        foreach ($invoice->lines as $line) {
            if ($line->product && $line->product->type !== ProductType::Service) {
                $goods += (float) $line->total_ht;
            } else {
                $services += (float) $line->total_ht;
            }
        }
        $total = (float) $invoice->total;
        $tax = (float) $invoice->tax_total;
        $label = $invoice->kind->label().' '.$invoice->number.' — '.$partner?->name;

        $lines = match ($invoice->kind) {
            InvoiceKind::Customer => [
                ['account' => S::CUSTOMERS, 'debit' => $total, 'customer_id' => $invoice->customer_id, 'label' => $partner?->name],
                ['account' => S::SALES_GOODS, 'credit' => $goods],
                ['account' => S::SALES_SERVICES, 'credit' => $services],
                ['account' => S::VAT_COLLECTED, 'credit' => $tax],
            ],
            InvoiceKind::CreditNote => [
                ['account' => S::SALES_GOODS, 'debit' => $goods],
                ['account' => S::SALES_SERVICES, 'debit' => $services],
                ['account' => S::VAT_COLLECTED, 'debit' => $tax],
                ['account' => S::CUSTOMERS, 'credit' => $total, 'customer_id' => $invoice->customer_id, 'label' => $partner?->name],
            ],
            InvoiceKind::Supplier => [
                ['account' => S::PURCHASES_GOODS, 'debit' => $goods],
                ['account' => S::PURCHASES_OTHER, 'debit' => $services],
                ['account' => S::VAT_DEDUCTIBLE, 'debit' => $tax],
                ['account' => S::SUPPLIERS, 'credit' => $total, 'supplier_id' => $invoice->supplier_id, 'label' => $partner?->name],
            ],
        };

        return $this->ledger->post($invoice->company_id, $invoice->kind === InvoiceKind::Supplier ? JournalType::Purchases : JournalType::Sales,
            $invoice->issued_on->toDateString(), $label, $lines, $invoice, $invoice->kind === InvoiceKind::Supplier ? $invoice->reference : $invoice->number);
    }

    public function payment(Payment $payment): ?JournalEntry
    {
        if ($payment->kind === PaymentKind::TransferIn || $this->alreadyPosted($payment)) {
            return null; // un virement est comptabilisé une seule fois, sur sa jambe « émise »
        }
        $payment->loadMissing(['account', 'customer', 'supplier', 'category', 'transferPayment.account', 'employee']);
        $amount = (float) $payment->amount_company;
        $treasury = $this->treasuryAccount($payment->account);
        $label = $payment->kind->label().' '.$payment->number.' — '.$payment->counterparty();

        $lines = match ($payment->kind) {
            PaymentKind::CustomerPayment => [
                ['account' => $treasury, 'debit' => $amount],
                ['account' => S::CUSTOMERS, 'credit' => $amount, 'customer_id' => $payment->customer_id, 'label' => $payment->customer?->name],
            ],
            PaymentKind::SupplierPayment => [
                ['account' => S::SUPPLIERS, 'debit' => $amount, 'supplier_id' => $payment->supplier_id, 'label' => $payment->supplier?->name],
                ['account' => $treasury, 'credit' => $amount],
            ],
            PaymentKind::Income => [
                ['account' => $treasury, 'debit' => $amount],
                ['account' => $payment->category?->ledger_code ?: S::MISC_INCOME, 'credit' => $amount, 'label' => $payment->category?->name],
            ],
            PaymentKind::Expense => [
                ['account' => $payment->category?->ledger_code ?: S::MISC_EXPENSE, 'debit' => $amount, 'label' => $payment->category?->name],
                ['account' => $treasury, 'credit' => $amount],
            ],
            PaymentKind::SalaryPayment => [
                ['account' => S::STAFF_PAYABLE, 'debit' => $amount, 'label' => $payment->payee],
                ['account' => $treasury, 'credit' => $amount],
            ],
            PaymentKind::TransferOut => [
                ['account' => $this->treasuryAccount($payment->transferPayment->account), 'debit' => $amount, 'label' => $payment->transferPayment->account->name],
                ['account' => $treasury, 'credit' => $amount, 'label' => $payment->account->name],
            ],
        };

        $journal = $payment->kind->isTransfer() ? JournalType::Miscellaneous
            : ($payment->account->type === TreasuryAccountType::Cash ? JournalType::Cash : JournalType::Bank);

        return $this->ledger->post($payment->company_id, $journal, $payment->paid_on->toDateString(), $label, $lines, $payment, $payment->reference ?: $payment->number);
    }

    public function payslip(Payslip $payslip): ?JournalEntry
    {
        if ($this->alreadyPosted($payslip)) {
            return null;
        }
        $payslip->loadMissing('employee');
        $social = collect($payslip->details ?? [])->where('kind', 'social');
        $taxes = collect($payslip->details ?? [])->where('kind', 'tax');
        $name = $payslip->employee->fullName();

        return $this->ledger->post($payslip->company_id, JournalType::Payroll, $payslip->periodEnd()->toDateString(),
            "Salaire {$payslip->periodLabel()} — {$name}", [
                ['account' => S::SALARIES, 'debit' => (float) $payslip->gross + (float) $payslip->allowances, 'label' => $name],
                ['account' => S::SOCIAL_CHARGES, 'debit' => (float) $payslip->employer_contributions],
                ['account' => S::SOCIAL_BODIES, 'credit' => $social->sum('employee') + $social->sum('employer')],
                ['account' => S::TAX_WITHHELD, 'credit' => $taxes->sum('employee') + $taxes->sum('employer')],
                ['account' => S::STAFF_ADVANCES, 'credit' => (float) $payslip->advances],
                ['account' => S::STAFF_PAYABLE, 'credit' => (float) $payslip->net_pay, 'label' => $name],
            ], $payslip, $payslip->number);
    }

    /**
     * Solde d'ouverture d'un compte de trésorerie : débit (ou crédit si découvert) du compte de trésorerie,
     * contrepartie en 471 « soldes d'ouverture à reclasser » (capital, report à nouveau, emprunt… selon le cas).
     */
    public function openingBalance(TreasuryAccount $account): ?JournalEntry
    {
        $opening = round((float) $account->opening_balance, 2);
        if ($opening == 0.0 || $this->alreadyPosted($account)) {
            return null;
        }
        $date = ($account->opened_on ?? $account->created_at ?? now())->toDateString();
        $currency = Company::whereKey($account->company_id)->value('currency');
        $rate = $account->currency === $currency ? 1.0 : ExchangeRate::withoutGlobalScope('company')->where('company_id', $account->company_id)
            ->where('currency', $account->currency)->whereDate('valid_on', '<=', $date)->latest('valid_on')->value('rate');
        if (! $rate) {
            return null; // pas de taux connu : à saisir manuellement
        }
        $amount = round($opening * (float) $rate, 2);

        return $this->ledger->post($account->company_id, JournalType::Miscellaneous, $date, "Solde d'ouverture — {$account->name}", [
            ['account' => $this->treasuryAccount($account), 'debit' => $amount, 'label' => $account->name],
            ['account' => S::OPENING_BALANCES, 'credit' => $amount, 'label' => 'Solde d\'ouverture à reclasser'],
        ], $account, 'Ouverture');
    }

    /** Annulation d'un document comptabilisé : contre-passation de son écriture. */
    public function cancel(Model $source): ?JournalEntry
    {
        $entry = JournalEntry::withoutGlobalScope('company')->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())->whereNull('reversed_entry_id')->latest('id')->first();

        if (! $entry || JournalEntry::withoutGlobalScope('company')->where('reversed_entry_id', $entry->id)->exists()) {
            return null;
        }

        return $this->ledger->reverse($entry, now()->toDateString(), 'Annulation : '.$entry->label);
    }

    public function treasuryAccount(TreasuryAccount $account): string
    {
        return match ($account->type) {
            TreasuryAccountType::Cash => S::CASH,
            TreasuryAccountType::MobileMoney => S::MOBILE_MONEY,
            TreasuryAccountType::Bank => S::BANK,
        };
    }

    /** Vrai si le document a une écriture en vigueur (comptabilisée et non contre-passée). */
    private function alreadyPosted(Model $source): bool
    {
        return JournalEntry::withoutGlobalScope('company')->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())->whereNull('reversed_entry_id')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('journal_entries as r')->whereColumn('r.reversed_entry_id', 'journal_entries.id'))
            ->exists();
    }
}
