<?php

namespace App\Console\Commands;

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\TreasuryAccount;
use App\Services\Accounting\AutoPosting;
use App\Services\Accounting\Ledger;
use App\Support\CurrentCompany;
use Illuminate\Console\Command;
use Throwable;

/**
 * Comptabilise les documents enregistrés avant la mise en service de la comptabilité
 * (factures émises, avoirs, règlements). Sans risque de doublon : un document déjà comptabilisé est ignoré.
 */
class BackfillAccounting extends Command
{
    protected $signature = 'douk:accounting-backfill {--company= : identifiant d\'une seule entreprise}';

    protected $description = 'Crée le plan comptable de chaque entreprise et comptabilise les factures et règlements existants';

    public function handle(Ledger $ledger, AutoPosting $posting, CurrentCompany $current): int
    {
        $companies = Company::query()->when($this->option('company'), fn ($q, $id) => $q->whereKey($id))->get();
        $previous = $current->get();

        foreach ($companies as $company) {
            $current->set($company);
            $ledger->setUp($company);
            $count = 0;
            $errors = 0;

            foreach (TreasuryAccount::orderBy('id')->get() as $account) {
                $count += $this->attempt(fn () => $posting->openingBalance($account), "solde d'ouverture {$account->name}", $errors);
            }

            $invoices = Invoice::whereNotNull('number')->whereNotNull('issued_on')->where('status', '!=', InvoiceStatus::Draft)
                ->orderBy('issued_on')->orderBy('id')->get()
                // Une facture fournisseur annulée n'a pas d'effet comptable ; une facture client annulée est compensée par son avoir.
                ->reject(fn (Invoice $i) => $i->kind === InvoiceKind::Supplier && $i->status === InvoiceStatus::Cancelled);
            foreach ($invoices as $invoice) {
                $count += $this->attempt(fn () => $posting->invoice($invoice), "facture {$invoice->number}", $errors);
            }

            $payments = Payment::where('status', Payment::STATUS_VALIDATED)->orderBy('paid_on')->orderBy('id')->get();
            foreach ($payments as $payment) {
                $count += $this->attempt(fn () => $posting->payment($payment), "opération {$payment->number}", $errors);
            }

            $this->line(sprintf('%s : %d écriture(s) créée(s)%s.', $company->name, $count, $errors ? ", {$errors} erreur(s)" : ''));
        }

        $current->set($previous);

        return self::SUCCESS;
    }

    private function attempt(callable $post, string $what, int &$errors): int
    {
        try {
            return $post() ? 1 : 0;
        } catch (Throwable $e) {
            $errors++;
            $this->warn("  {$what} : {$e->getMessage()}");

            return 0;
        }
    }
}
