<?php

namespace Tests\Feature\Finance;

use App\Enums\CompanyRole;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentKind;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\TransactionCategory;
use App\Models\TreasuryAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TreasuryTest extends TestCase
{
    use RefreshDatabase;

    private function issuedInvoice(Customer $customer, string $amount, string $date = '2026-12-01'): Invoice
    {
        $this->post('/invoices', ['customer_id' => $customer->id, 'issued_on' => $date,
            'lines' => [['description' => 'Prestation', 'quantity' => '1', 'unit_price' => $amount]]])->assertSessionHasNoErrors();
        $invoice = Invoice::latest('id')->firstOrFail();
        $this->post("/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();

        return $invoice->fresh();
    }

    public function test_new_company_gets_a_cash_account_and_categories(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $cash = TreasuryAccount::firstOrFail();
        $this->assertSame('Caisse principale', $cash->name);
        $this->assertSame($company->currency, $cash->currency);
        $this->assertTrue($cash->is_default);
        $this->assertGreaterThan(5, TransactionCategory::count());

        foreach (['/finance/accounts', "/finance/accounts/{$cash->id}", '/finance/payments', '/finance/payments/create',
            '/finance/payments/create?kind=expense', '/finance/payments/create?kind=supplier_payment', '/finance/payments/create?kind=income',
            '/finance/payments/transfer', '/finance/rates', '/finance/categories', '/finance/balances', '/finance/balances?side=suppliers',
            '/finance/accounts/create', "/finance/accounts/{$cash->id}/edit", "/finance/accounts/{$cash->id}/export", '/finance/payments/export',
            '/finance/balances/export', "/finance/accounts/{$cash->id}?from=n'importe&to=2026-13-45"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_customer_payment_auto_allocates_oldest_invoices_first(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();
        $old = $this->issuedInvoice($customer, '100000', '2026-11-01');
        $recent = $this->issuedInvoice($customer, '50000', '2026-12-01');
        $cash = TreasuryAccount::firstOrFail();

        $this->get("/finance/payments/create?kind=customer_payment&partner={$customer->id}&invoice={$recent->id}")
            ->assertOk()->assertSee($old->number)->assertSee($recent->number);

        // Trop payé : refusé
        $this->post('/finance/payments', ['kind' => 'customer_payment', 'customer_id' => $customer->id, 'treasury_account_id' => $cash->id,
            'paid_on' => '2026-12-11', 'amount' => '160 000', 'method' => 'cash'])->assertSessionHasErrors('amount');

        $this->post('/finance/payments', ['kind' => 'customer_payment', 'customer_id' => $customer->id, 'treasury_account_id' => $cash->id,
            'paid_on' => '2026-12-11', 'amount' => '120 000', 'method' => 'cash'])->assertSessionHasNoErrors();

        $payment = Payment::firstOrFail();
        $this->assertSame('ENC-2026-00001', $payment->number);
        $this->assertSame(InvoiceStatus::Paid, $old->fresh()->status);
        $this->assertSame(InvoiceStatus::PartiallyPaid, $recent->fresh()->status);
        $this->assertEquals(20000, (float) $recent->fresh()->amount_paid);
        $this->assertEquals(30000, $customer->balance());
        $this->assertEquals(120000, $cash->balance());

        // Une facture payée ne s'annule plus
        $this->post("/invoices/{$old->id}/cancel")->assertSessionHas('error');

        $this->get("/finance/payments/{$payment->id}")->assertOk()->assertSee($old->number);
        $this->get("/finance/payments/{$payment->id}/print")->assertOk()->assertSee('cent vingt mille', false);
        $this->get("/invoices/{$old->id}")->assertOk()->assertSee($payment->number);

        // Annulation du règlement : les factures redeviennent dues
        $this->post("/finance/payments/{$payment->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame(InvoiceStatus::Issued, $old->fresh()->status);
        $this->assertEquals(0, (float) $recent->fresh()->amount_paid);
        $this->assertEquals(0, $cash->balance());
        $this->post("/finance/payments/{$payment->id}/cancel")->assertSessionHas('error');
    }

    public function test_manual_allocation_must_match_amount(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();
        $first = $this->issuedInvoice($customer, '100000');
        $second = $this->issuedInvoice($customer, '50000');
        $cash = TreasuryAccount::firstOrFail();
        $base = ['kind' => 'customer_payment', 'customer_id' => $customer->id, 'treasury_account_id' => $cash->id, 'paid_on' => '2026-12-11'];

        $this->post('/finance/payments', [...$base, 'amount' => '40000', 'allocations' => [$second->id => '30000']])->assertSessionHasErrors('amount');
        $this->post('/finance/payments', [...$base, 'amount' => '60000', 'allocations' => [$second->id => '60000']])->assertSessionHasErrors("allocations.{$second->id}");
        $this->post('/finance/payments', [...$base, 'amount' => '50000', 'allocations' => [$second->id => '50 000', $first->id => '']])->assertSessionHasNoErrors();

        $this->assertSame(InvoiceStatus::Paid, $second->fresh()->status);
        $this->assertSame(InvoiceStatus::Issued, $first->fresh()->status);
    }

    public function test_expenses_cannot_overdraw_cash_but_bank_can(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $cash = TreasuryAccount::firstOrFail();
        $rent = TransactionCategory::where('direction', 'out')->where('name', 'Loyer')->firstOrFail();
        $capital = TransactionCategory::where('direction', 'in')->firstOrFail();

        $this->post('/finance/payments', ['kind' => 'expense', 'treasury_account_id' => $cash->id, 'paid_on' => '2026-12-11',
            'amount' => '1000', 'transaction_category_id' => $rent->id])->assertSessionHasErrors('amount');

        // Mauvaise catégorie (recette pour une dépense)
        $this->post('/finance/payments', ['kind' => 'income', 'treasury_account_id' => $cash->id, 'paid_on' => '2026-12-11',
            'amount' => '1000', 'transaction_category_id' => $rent->id])->assertSessionHasErrors('transaction_category_id');

        $this->post('/finance/payments', ['kind' => 'income', 'treasury_account_id' => $cash->id, 'paid_on' => '2026-12-11',
            'amount' => '500000', 'transaction_category_id' => $capital->id, 'payee' => 'Associé'])->assertSessionHasNoErrors();
        $this->post('/finance/payments', ['kind' => 'expense', 'treasury_account_id' => $cash->id, 'paid_on' => '2026-12-11',
            'amount' => '150000', 'transaction_category_id' => $rent->id, 'payee' => 'Propriétaire'])->assertSessionHasNoErrors();
        $this->assertEquals(350000, $cash->balance());
        $this->assertSame('DEC-2026-00001', Payment::where('kind', 'expense')->value('number'));
        $this->get("/finance/accounts/{$cash->id}?from=2026-12-01&to=2026-12-31")->assertOk()
            ->assertSee('DEC-2026-00001')->assertSee('Propriétaire')->assertSee('350 000 XOF');

        // Banque : découvert autorisé
        $this->post('/finance/accounts', ['name' => 'Banque CBAO', 'type' => 'bank', 'currency' => 'xof', 'opening_balance' => '0'])->assertSessionHasNoErrors();
        $bank = TreasuryAccount::where('name', 'Banque CBAO')->firstOrFail();
        $this->post('/finance/payments', ['kind' => 'expense', 'treasury_account_id' => $bank->id, 'paid_on' => '2026-12-11',
            'amount' => '25000', 'transaction_category_id' => $rent->id])->assertSessionHasNoErrors();
        $this->assertEquals(-25000, $bank->balance());

        // Annuler la recette rendrait la caisse négative : refusé
        $income = Payment::where('kind', 'income')->firstOrFail();
        $this->post("/finance/payments/{$income->id}/cancel")->assertSessionHasErrors('amount');

        // Devise et solde d'ouverture figés une fois des opérations saisies
        $this->put("/finance/accounts/{$bank->id}", ['name' => 'Banque CBAO', 'type' => 'bank', 'currency' => 'EUR', 'opening_balance' => '0', 'is_active' => '1'])
            ->assertSessionHasErrors('currency');
    }

    public function test_transfer_between_accounts_and_currencies(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $cash = TreasuryAccount::firstOrFail();
        $cash->update(['opening_balance' => 1000000]);
        $this->post('/finance/accounts', ['name' => 'Banque', 'type' => 'bank', 'currency' => 'XOF']);
        $this->post('/finance/accounts', ['name' => 'Compte EUR', 'type' => 'bank', 'currency' => 'EUR']);
        $bank = TreasuryAccount::where('name', 'Banque')->firstOrFail();
        $euro = TreasuryAccount::where('name', 'Compte EUR')->firstOrFail();

        $this->post('/finance/payments/transfer', ['from_account_id' => $cash->id, 'to_account_id' => $cash->id, 'paid_on' => '2026-12-11', 'amount' => '1'])
            ->assertSessionHasErrors('to_account_id');
        $this->post('/finance/payments/transfer', ['from_account_id' => $cash->id, 'to_account_id' => $bank->id, 'paid_on' => '2026-12-11', 'amount' => '2000000'])
            ->assertSessionHasErrors('amount');
        $this->post('/finance/payments/transfer', ['from_account_id' => $cash->id, 'to_account_id' => $bank->id, 'paid_on' => '2026-12-11', 'amount' => '400 000'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(600000, $cash->balance());
        $this->assertEquals(400000, $bank->balance());
        $this->assertSame(['VIR-2026-00001-E', 'VIR-2026-00001-R'], Payment::orderBy('id')->pluck('number')->all());

        // Vers l'euro sans taux : refusé ; avec un taux enregistré : converti
        $this->post('/finance/payments/transfer', ['from_account_id' => $bank->id, 'to_account_id' => $euro->id, 'paid_on' => '2026-12-11', 'amount' => '655957'])
            ->assertSessionHasErrors('exchange_rate');
        $this->post('/finance/rates', ['currency' => 'eur', 'rate' => '655,957', 'valid_on' => '2026-01-01'])->assertSessionHasNoErrors();
        $this->post('/finance/payments/transfer', ['from_account_id' => $bank->id, 'to_account_id' => $euro->id, 'paid_on' => '2026-12-11', 'amount' => '327 978,5'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(500, $euro->balance());
        $leg = Payment::where('treasury_account_id', $euro->id)->firstOrFail();
        $this->assertEquals(327978.5, (float) $leg->amount_company);

        // Annuler un virement annule ses deux côtés
        $first = Payment::where('number', 'VIR-2026-00001-E')->firstOrFail();
        $this->post("/finance/payments/{$first->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame(2, Payment::where('number', 'like', 'VIR-2026-00001%')->where('status', 'cancelled')->count());
        $this->assertEquals(1000000, $cash->balance());

        $this->post('/finance/rates', ['currency' => 'XOF', 'rate' => '1', 'valid_on' => '2026-01-01'])->assertSessionHasErrors('currency');
    }

    public function test_supplier_payment_in_foreign_currency(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $supplier = Supplier::factory()->create();
        $this->post('/purchases/invoices', ['supplier_id' => $supplier->id, 'issued_on' => '2026-12-01', 'reference' => 'INV-77',
            'lines' => [['description' => 'Machine', 'quantity' => '1', 'unit_price' => '655957']]]);
        $invoice = Invoice::firstOrFail();
        $this->post("/purchases/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();

        $this->post('/finance/accounts', ['name' => 'Compte EUR', 'type' => 'bank', 'currency' => 'EUR']);
        $euro = TreasuryAccount::where('currency', 'EUR')->firstOrFail();

        $this->post('/finance/payments', ['kind' => 'supplier_payment', 'supplier_id' => $supplier->id, 'treasury_account_id' => $euro->id,
            'paid_on' => '2026-12-11', 'amount' => '1000', 'exchange_rate' => '655,957'])->assertSessionHasNoErrors();
        $payment = Payment::firstOrFail();
        $this->assertSame(PaymentKind::SupplierPayment, $payment->kind);
        $this->assertEquals(655957, (float) $payment->amount_company);
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertEquals(-1000, $euro->balance());
        $this->assertEquals(0, $supplier->balance());
    }

    public function test_credit_limit_blocks_order_confirmation(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create(['credit_limit' => 150000]);
        $this->issuedInvoice($customer, '100000');

        $this->post('/sales/orders', ['customer_id' => $customer->id, 'issued_on' => '2026-12-11',
            'lines' => [['description' => 'Gros lot', 'quantity' => '1', 'unit_price' => '60000']]]);
        $order = Sale::latest('id')->firstOrFail();
        $this->post("/sales/orders/{$order->id}/confirm")->assertSessionHas('error');

        $cash = TreasuryAccount::firstOrFail();
        $this->post('/finance/payments', ['kind' => 'customer_payment', 'customer_id' => $customer->id, 'treasury_account_id' => $cash->id,
            'paid_on' => '2026-12-11', 'amount' => '20000']);
        $this->post("/sales/orders/{$order->id}/confirm")->assertSessionHasNoErrors();
    }

    public function test_permissions_and_isolation(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $cash = TreasuryAccount::firstOrFail();

        $this->actingAsMember(CompanyRole::Seller, $company);
        $this->get('/finance/accounts')->assertForbidden();
        $this->get('/finance/balances')->assertOk(); // créances clients visibles par la vente
        $this->get('/finance/balances?side=suppliers')->assertForbidden();

        $this->actingAsMember(CompanyRole::Viewer, $company);
        $this->get('/finance/accounts')->assertOk();
        $this->post('/finance/payments', ['kind' => 'income'])->assertForbidden();

        $this->actingAsMember(CompanyRole::Owner, Company::factory()->create());
        $this->get("/finance/accounts/{$cash->id}")->assertNotFound();
        $other = TreasuryAccount::firstOrFail();
        $this->assertNotSame($cash->id, $other->id);
        $this->post('/finance/payments', ['kind' => 'income', 'treasury_account_id' => $cash->id, 'paid_on' => '2026-12-11', 'amount' => '5',
            'transaction_category_id' => TransactionCategory::first()->id])->assertSessionHasErrors('treasury_account_id');
    }
}
