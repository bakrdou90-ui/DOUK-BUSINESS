<?php

namespace Tests\Feature\Reports;

use App\Enums\CompanyRole;
use App\Enums\StockMovementType;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\TreasuryAccount;
use App\Models\Warehouse;
use App\Services\Reports\BusinessReports;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function issue(string $url, array $data): Invoice
    {
        $this->post($url, $data)->assertSessionHasNoErrors();
        $invoice = Invoice::latest('id')->firstOrFail();
        $this->post("{$url}/{$invoice->id}/issue")->assertSessionHasNoErrors();

        return $invoice->fresh();
    }

    public function test_sales_margins_purchases_aging_stock_cash_and_result(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $alpha = Customer::factory()->create(['name' => 'Alpha SARL', 'payment_terms' => 30]);
        $beta = Customer::factory()->create(['name' => 'Beta SA']);
        $supplier = Supplier::factory()->create(['name' => 'Grossiste Dakar']);
        $product = Product::factory()->create(['name' => 'Sac de riz', 'purchase_price' => 10000, 'sale_price' => 15000]);
        app(StockService::class)->record($product, Warehouse::firstOrFail(), StockMovementType::In, 20, 10000);

        $this->issue('/invoices', ['customer_id' => $alpha->id, 'issued_on' => '2026-10-05',
            'lines' => [['product_id' => $product->id, 'description' => 'Sac de riz', 'quantity' => '4', 'unit_price' => '15000', 'tax_rate' => '18']]]);
        $this->issue('/invoices', ['customer_id' => $beta->id, 'issued_on' => '2026-11-10',
            'lines' => [['description' => 'Livraison', 'quantity' => '1', 'unit_price' => '20000', 'tax_rate' => '0']]]);
        $cancelled = $this->issue('/invoices', ['customer_id' => $beta->id, 'issued_on' => '2026-11-12',
            'lines' => [['description' => 'Erreur', 'quantity' => '1', 'unit_price' => '99000']]]);
        $this->post("/invoices/{$cancelled->id}/cancel")->assertSessionMissing('error');
        $this->issue('/purchases/invoices', ['supplier_id' => $supplier->id, 'issued_on' => '2026-11-02', 'reference' => 'GD-1',
            'lines' => [['description' => 'Riz', 'quantity' => '10', 'unit_price' => '10000', 'tax_rate' => '18']]]);
        $cash = TreasuryAccount::firstOrFail();
        $this->post('/finance/payments', ['kind' => 'customer_payment', 'customer_id' => $beta->id, 'treasury_account_id' => $cash->id,
            'paid_on' => '2026-11-15', 'amount' => '20000', 'method' => 'cash'])->assertSessionHasNoErrors();

        $reports = app(BusinessReports::class);
        $byCustomer = $reports->sales('2026-01-01', '2026-12-31', 'customer');
        $this->assertEquals(80000.0, $byCustomer->sum('revenue')); // 60 000 + 20 000, la facture annulée est compensée par l'avoir
        $this->assertSame('Alpha SARL', $byCustomer->first()->label);
        $byMonth = $reports->sales('2026-01-01', '2026-12-31', 'month');
        // L'avoir d'annulation est daté du jour où la facture est annulée
        $this->assertEquals(['2026-10' => 60000.0, '2026-11' => 119000.0, now()->format('Y-m') => -99000.0], $byMonth->pluck('revenue', 'key')->filter()->all());
        $byProduct = $reports->sales('2026-01-01', '2026-12-31', 'product');
        $this->assertEquals(4.0, $byProduct->firstWhere('label', 'Sac de riz')->quantity);

        $margin = $reports->margins('2026-01-01', '2026-12-31')->first();
        $this->assertEquals([60000.0, 40000.0, 20000.0, 33.3], [$margin->revenue, $margin->cost, $margin->margin, $margin->rate]);

        $purchases = $reports->purchases('2026-01-01', '2026-12-31');
        $this->assertEquals(118000.0, $purchases->first()->due);

        $aging = $reports->aging('customers', '2026-12-20');
        $this->assertEquals(70800.0, $aging['totals']['total']);
        $this->assertEquals(70800.0, $aging['totals']['d60']); // échéance 4 novembre : 46 jours de retard
        $this->assertEquals(118000.0, $reports->aging('suppliers', '2026-12-20')['totals']['total']);

        $stock = $reports->stockValuation();
        $this->assertEquals(20 * 10000.0, $stock->firstWhere('name', 'Sac de riz')->value);

        $flow = $reports->cashFlow('2026-10-01', '2026-12-31');
        $this->assertCount(3, $flow);
        $this->assertEquals(20000.0, $flow->firstWhere('key', '2026-11')->in);

        $result = $reports->incomeStatement('2026-01-01', '2026-12-31');
        $this->assertEquals(80000.0, $result['total_income']);
        $this->assertEquals(100000.0, $result['total_expenses']);
        $this->assertEquals(-20000.0, $result['result']);

        foreach (['/reports', '/reports/sales', '/reports/sales?by=product&range=month', '/reports/sales?by=month&from=2026-01-01&to=2026-12-31',
            '/reports/margins?range=last_year', '/reports/purchases', '/reports/purchases?by=month&from=2026-01-01&to=2026-12-31',
            '/reports/aging', '/reports/aging?side=suppliers', '/reports/stock', '/reports/stock?warehouse='.Warehouse::first()->id,
            '/reports/cash-flow?range=quarter', '/reports/income-statement?from=2026-01-01&to=2026-12-31', '/reports/sales?from=nope&to=2026-99-99', '/dashboard'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/reports/sales?from=2026-01-01&to=2026-12-31')->assertSee('Alpha SARL')->assertSee('80 000');
        $this->get('/dashboard')->assertSee('Chiffre d\'affaires HT — 12 mois', false)->assertSee('<svg', false);

        foreach (['/reports/sales?export=csv', '/reports/margins?export=csv', '/reports/purchases?export=csv', '/reports/aging?export=csv',
            '/reports/stock?export=csv', '/reports/cash-flow?export=csv', '/reports/income-statement?export=csv'] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        }
        $csv = $this->get('/reports/sales?export=csv&from=2026-01-01&to=2026-12-31')->streamedContent();
        $this->assertStringContainsString('"Alpha SARL";4;1;60000;10800;70800', $csv);
    }

    public function test_permissions_and_isolation(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        Customer::factory()->create(['name' => 'Client secret']);

        $this->actingAsMember(CompanyRole::Seller, $company);
        $this->get('/reports')->assertForbidden();
        $this->get('/reports/sales')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertDontSee('Trésorerie disponible');

        $this->actingAsMember(CompanyRole::Storekeeper, $company);
        $this->get('/reports/stock')->assertForbidden(); // pas de permission « rapports »

        $this->actingAsMember(CompanyRole::Accountant, $company);
        $this->get('/reports/income-statement')->assertOk();
        $this->get('/reports/stock')->assertOk();

        $this->actingAsMember(CompanyRole::Viewer, $company);
        $this->get('/reports/cash-flow')->assertOk();

        $this->actingAsMember(CompanyRole::Owner, Company::factory()->create());
        $this->get('/reports/aging')->assertOk()->assertDontSee('Client secret');
    }
}
