<?php

namespace Database\Seeders;

use App\Actions\Finance\RecordPayment;
use App\Actions\Finance\TransferFunds;
use App\Enums\InvoiceKind;
use App\Enums\PaymentKind;
use App\Models\Company;
use App\Models\ExchangeRate;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\TransactionCategory;
use App\Models\TreasuryAccount;
use App\Support\CurrentCompany;
use Illuminate\Database\Seeder;

/**
 * Trésorerie de démonstration (phase 6) pour « Douk Démo » : comptes, règlements, dépenses, virement.
 * N'agit que si l'entreprise de démonstration existe et n'a encore aucune opération.
 */
class DemoTreasurySeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('slug', 'douk-demo')->first();
        if (! $company) {
            return;
        }
        app(CurrentCompany::class)->set($company);

        if (Payment::exists()) {
            $this->command?->info('La trésorerie de démonstration existe déjà.');

            return;
        }

        Company::createTreasuryDefaults($company);
        $today = now()->toDateString();
        $cash = TreasuryAccount::where('type', 'cash')->orderBy('id')->first();
        $cash->update(['opening_balance' => 350000, 'opened_on' => now()->startOfMonth()->toDateString()]);
        $bank = TreasuryAccount::firstOrCreate(['name' => 'Banque CBAO'], ['type' => 'bank', 'currency' => $company->currency,
            'bank_name' => 'CBAO Groupe Attijariwafa', 'account_number' => 'SN012 01001 036123456789 45', 'opening_balance' => 2500000]);
        TreasuryAccount::firstOrCreate(['name' => 'Wave boutique'], ['type' => 'mobile_money', 'currency' => $company->currency,
            'bank_name' => 'Wave', 'account_number' => '77 000 00 00']);
        TreasuryAccount::firstOrCreate(['name' => 'Compte en euros'], ['type' => 'bank', 'currency' => 'EUR', 'bank_name' => 'Société Générale', 'opening_balance' => 1500]);
        ExchangeRate::firstOrCreate(['currency' => 'EUR', 'valid_on' => '2026-01-01'], ['rate' => 655.957]);
        ExchangeRate::firstOrCreate(['currency' => 'USD', 'valid_on' => now()->startOfMonth()->toDateString()], ['rate' => 605.5]);

        $record = app(RecordPayment::class);

        // Acompte sur la facture client émise
        $invoice = Invoice::ofKind(InvoiceKind::Customer)->open()->first();
        if ($invoice) {
            $record(PaymentKind::CustomerPayment, ['customer_id' => $invoice->customer_id, 'treasury_account_id' => $cash->id,
                'paid_on' => $today, 'amount' => round((float) $invoice->total / 2), 'method' => 'cash']);
        }
        // Paiement partiel de la facture fournisseur, par la banque
        $supplierInvoice = Invoice::ofKind(InvoiceKind::Supplier)->open()->first();
        if ($supplierInvoice) {
            $record(PaymentKind::SupplierPayment, ['supplier_id' => $supplierInvoice->supplier_id, 'treasury_account_id' => $bank->id,
                'paid_on' => $today, 'amount' => 200000, 'method' => 'bank_transfer', 'reference' => 'VIR-CBAO-5521']);
        }

        $expense = fn (string $category, float $amount, string $payee, TreasuryAccount $account) => $record(PaymentKind::Expense, [
            'treasury_account_id' => $account->id, 'paid_on' => $today, 'amount' => $amount, 'payee' => $payee, 'method' => 'cash',
            'transaction_category_id' => TransactionCategory::where('direction', 'out')->where('name', $category)->value('id'),
        ]);
        $expense('Loyer', 150000, 'SCI Plateau', $bank);
        $expense('Électricité et eau', 42500, 'Senelec', $cash);
        $expense('Transport et carburant', 15000, 'Station Total', $cash);

        app(TransferFunds::class)(['from_account_id' => $cash->id, 'to_account_id' => $bank->id, 'paid_on' => $today,
            'amount' => 100000, 'reference' => 'Versement n° 0042']);

        $this->command?->info('Comptes, règlements, dépenses et virement de démonstration créés.');
    }
}
