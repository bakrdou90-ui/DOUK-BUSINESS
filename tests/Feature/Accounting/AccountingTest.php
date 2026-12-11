<?php

namespace Tests\Feature\Accounting;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\Payment;
use App\Models\Supplier;
use App\Models\TreasuryAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    use RefreshDatabase;

    private function issue(string $url, array $data): Invoice
    {
        $this->post($url, $data)->assertSessionHasNoErrors();
        $invoice = Invoice::latest('id')->firstOrFail();
        $this->post("{$url}/{$invoice->id}/issue")->assertSessionHasNoErrors();

        return $invoice->fresh();
    }

    /** @return array<string, float> solde (débit − crédit) par compte */
    private function balances(): array
    {
        return JournalLine::with('account')->get()->groupBy(fn ($l) => $l->account->code)
            ->map(fn ($lines) => round($lines->sum('debit') - $lines->sum('credit'), 2))->all();
    }

    private function assertBalanced(): void
    {
        $this->assertEqualsWithDelta((float) JournalLine::sum('debit'), (float) JournalLine::sum('credit'), 0.001);
    }

    public function test_invoices_and_payments_are_posted_automatically(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();
        $supplier = Supplier::factory()->create();

        $invoice = $this->issue('/invoices', ['customer_id' => $customer->id, 'issued_on' => '2026-12-01',
            'lines' => [['description' => 'Conseil', 'quantity' => '2', 'unit_price' => '50 000', 'tax_rate' => '18']]]);
        $entry = JournalEntry::where('source_type', $invoice->getMorphClass())->where('source_id', $invoice->id)->firstOrFail();
        $this->assertSame('VT', $entry->journal->code);
        $this->assertSame('EC-2026-00001', $entry->number);
        $this->assertEquals(['411' => 118000.0, '706' => -100000.0, '443' => -18000.0], $this->balances());

        $this->issue('/purchases/invoices', ['supplier_id' => $supplier->id, 'issued_on' => '2026-12-02', 'reference' => 'F-778',
            'lines' => [['description' => 'Fournitures', 'quantity' => '1', 'unit_price' => '20000', 'tax_rate' => '18']]]);

        $cash = TreasuryAccount::firstOrFail();
        $this->post('/finance/payments', ['kind' => 'customer_payment', 'customer_id' => $customer->id, 'treasury_account_id' => $cash->id,
            'paid_on' => '2026-12-05', 'amount' => '118000', 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->post('/finance/payments', ['kind' => 'supplier_payment', 'supplier_id' => $supplier->id, 'treasury_account_id' => $cash->id,
            'paid_on' => '2026-12-06', 'amount' => '23600', 'method' => 'cash'])->assertSessionHasNoErrors();

        $b = $this->balances();
        $this->assertEquals(0.0, $b['411']);
        $this->assertEquals(0.0, $b['401']);
        $this->assertEquals(94400.0, $b['571']);
        $this->assertEquals(20000.0, $b['605']);
        $this->assertEquals(3600.0, $b['445']);
        $this->assertBalanced();

        // Annulation d'un règlement : contre-passation, pas de suppression
        $payment = Payment::where('kind', 'supplier_payment')->firstOrFail();
        $this->post("/finance/payments/{$payment->id}/cancel")->assertSessionHasNoErrors();
        $this->assertEquals(-23600.0, $this->balances()['401']);
        $this->assertSame(5, JournalEntry::count());
        $this->assertSame(1, JournalEntry::whereNotNull('reversed_entry_id')->count());

        // Avoir sur une facture client non réglée : contrepassation des ventes
        $second = $this->issue('/invoices', ['customer_id' => $customer->id, 'issued_on' => '2026-12-07',
            'lines' => [['description' => 'Audit', 'quantity' => '1', 'unit_price' => '40000', 'tax_rate' => '18']]]);
        $this->assertEquals(-140000.0, $this->balances()['706']);
        $this->post("/invoices/{$second->id}/cancel")->assertSessionHasNoErrors()->assertSessionMissing('error');
        $b = $this->balances();
        $this->assertEquals(-100000.0, $b['706']);
        $this->assertEquals(-18000.0, $b['443']);
        $this->assertEquals(0.0, $b['411']);
        $this->assertBalanced();

        // Pages
        $entry = JournalEntry::firstOrFail();
        foreach (['/accounting/entries', '/accounting/entries?journal=VT&from=2026-12-01&to=2026-12-31&q=FAC', "/accounting/entries/{$entry->id}",
            '/accounting/entries/create', '/accounting/accounts', '/accounting/trial-balance', '/accounting/trial-balance?from=2026-01-01&to=2026-12-31',
            '/accounting/ledger?account='.LedgerAccount::where('code', '411')->value('id').'&from=2026-01-01&to=2026-12-31',
            '/accounting/entries/export', '/accounting/trial-balance/export?from=2026-01-01&to=2026-12-31',
            '/accounting/ledger/export?account='.LedgerAccount::where('code', '571')->value('id'), '/accounting/ledger?from=xx'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/accounting/trial-balance?from=2026-01-01&to=2026-12-31')->assertSee('Totaux')->assertSee('Clients');
    }

    public function test_manual_entry_must_balance_and_can_be_reversed(): void
    {
        $this->actingAsMember(CompanyRole::Accountant);
        $this->get('/accounting/entries/create')->assertOk();
        $capital = LedgerAccount::where('code', '101')->value('id');
        $bank = LedgerAccount::where('code', '521')->value('id');

        $this->post('/accounting/entries', ['journal' => 'OD', 'entry_date' => '2026-12-01', 'label' => 'Apport en capital', 'lines' => [
            ['ledger_account_id' => $bank, 'debit' => '1 000 000'], ['ledger_account_id' => $capital, 'credit' => '900 000'],
        ]])->assertSessionHasErrors('lines');
        $this->assertSame(0, JournalEntry::count());

        $this->post('/accounting/entries', ['journal' => 'OD', 'entry_date' => '2026-12-01', 'label' => 'Apport en capital', 'lines' => [
            ['ledger_account_id' => $bank, 'debit' => '1 000 000'], ['ledger_account_id' => $capital, 'credit' => '1 000 000,00'],
            ['ledger_account_id' => '', 'debit' => ''],
        ]])->assertSessionHasNoErrors();
        $entry = JournalEntry::firstOrFail();
        $this->assertCount(2, $entry->lines);

        // Immuable
        try {
            $entry->update(['label' => 'x']);
            $this->fail('Une écriture ne doit pas être modifiable.');
        } catch (LogicException) {
        }

        $this->post("/accounting/entries/{$entry->id}/reverse")->assertSessionHasNoErrors();
        $this->assertSame(2, JournalEntry::count());
        $this->assertEquals([], array_filter($this->balances()));
        $this->post("/accounting/entries/{$entry->id}/reverse")->assertSessionHas('error');

        // Sous-compte
        $this->post('/accounting/accounts', ['code' => '5211', 'name' => 'Banque CBAO'])->assertSessionHasNoErrors();
        $this->assertSame(5, LedgerAccount::where('code', '5211')->value('class'));
        $this->post('/accounting/accounts', ['code' => '5211', 'name' => 'Doublon'])->assertSessionHasErrors('code');
        $this->post('/accounting/accounts', ['code' => 'ABC', 'name' => 'Invalide'])->assertSessionHasErrors('code');
        $this->post('/accounting/accounts/'.LedgerAccount::where('code', '571')->value('id').'/toggle')->assertSessionHas('error');
    }

    public function test_document_entries_cannot_be_reversed_by_hand_and_opening_balances_are_posted(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $this->post('/finance/accounts', ['name' => 'Banque BHS', 'type' => 'bank', 'currency' => 'XOF', 'opening_balance' => '500 000',
            'opened_on' => '2026-12-01', 'is_active' => '1'])->assertSessionHasNoErrors();
        $entry = JournalEntry::firstOrFail();
        $this->assertSame("Solde d'ouverture — Banque BHS", $entry->label);
        $this->assertEquals(['521' => 500000.0, '471' => -500000.0], $this->balances());

        $this->post("/accounting/entries/{$entry->id}/reverse")->assertSessionHas('error');

        // Correction du solde d'ouverture (compte sans opération) : nouvelle écriture
        $account = TreasuryAccount::where('name', 'Banque BHS')->firstOrFail();
        $this->put("/finance/accounts/{$account->id}", ['name' => 'Banque BHS', 'type' => 'bank', 'currency' => 'XOF', 'opening_balance' => '600000',
            'opened_on' => '2026-12-01', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertEquals(600000.0, $this->balances()['521']);
        $this->assertSame(3, JournalEntry::count());
    }

    public function test_backfill_command_is_idempotent(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();
        $this->issue('/invoices', ['customer_id' => $customer->id, 'issued_on' => '2026-12-01',
            'lines' => [['description' => 'Conseil', 'quantity' => '1', 'unit_price' => '10000']]]);
        // Simule des données antérieures à la comptabilité
        \DB::table('journal_lines')->delete();
        \DB::table('journal_entries')->delete();

        $this->artisan('douk:accounting-backfill')->assertSuccessful();
        $this->assertSame(1, JournalEntry::count());
        $this->artisan('douk:accounting-backfill')->assertSuccessful();
        $this->assertSame(1, JournalEntry::count());
        $this->assertSame($company->id, JournalEntry::first()->company_id);
    }

    public function test_permissions_and_isolation(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $this->post('/finance/accounts', ['name' => 'Banque', 'type' => 'bank', 'currency' => 'XOF', 'opening_balance' => '1000', 'is_active' => '1']);
        $entry = JournalEntry::firstOrFail();

        $this->actingAsMember(CompanyRole::Seller, $company);
        $this->get('/accounting/entries')->assertForbidden();
        $this->get('/accounting/trial-balance')->assertForbidden();

        $this->actingAsMember(CompanyRole::Viewer, $company);
        $this->get('/accounting/entries')->assertOk();
        $this->get('/accounting/entries/create')->assertForbidden();
        $this->post('/accounting/accounts', ['code' => '5212', 'name' => 'X'])->assertForbidden();

        $this->actingAsMember(CompanyRole::Manager, $company);
        $this->get('/accounting/entries/create')->assertForbidden();

        $this->actingAsMember(CompanyRole::Owner, Company::factory()->create());
        $this->get("/accounting/entries/{$entry->id}")->assertNotFound();
        $this->get('/accounting/trial-balance')->assertOk()->assertDontSee('Banque');
    }
}
