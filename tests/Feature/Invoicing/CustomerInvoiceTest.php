<?php

namespace Tests\Feature\Invoicing;

use App\Enums\CompanyRole;
use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\SaleType;
use App\Enums\StockMovementType;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_from_confirmed_order(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $customer = Customer::factory()->create(['payment_terms' => 15]);
        $this->post('/sales/orders', ['customer_id' => $customer->id, 'issued_on' => '2026-12-10',
            'lines' => [['description' => 'Prestation', 'quantity' => '2', 'unit_price' => '50000', 'tax_rate' => '18']]]);
        $order = Sale::ofType(SaleType::Order)->firstOrFail();

        // Brouillon de commande : pas de facture
        $this->post("/sales/orders/{$order->id}/invoice")->assertSessionHas('error');

        $this->post("/sales/orders/{$order->id}/confirm");
        $this->post("/sales/orders/{$order->id}/invoice")->assertRedirect();
        $invoice = Invoice::firstOrFail();
        $this->assertSame(InvoiceKind::Customer, $invoice->kind);
        $this->assertTrue($invoice->isDraft());
        $this->assertNull($invoice->number);
        $this->assertEquals(118000, (float) $invoice->total);
        $this->get("/sales/orders/{$order->id}")->assertSee('Facturée');

        // Une seule facture par commande
        $this->post("/sales/orders/{$order->id}/invoice")->assertSessionHas('error');

        $this->post("/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();
        $invoice->refresh();
        $this->assertSame('FAC-2026-00001', $invoice->number);
        $this->assertSame(InvoiceStatus::Issued, $invoice->status);
        $this->assertSame($invoice->issued_on->copy()->addDays(15)->toDateString(), $invoice->due_on->toDateString());
        $this->assertFalse($invoice->stock_moved);
        $this->assertEquals(118000, $customer->balance());

        // Émise : figée
        $this->get("/invoices/{$invoice->id}/edit")->assertRedirect();
        $this->delete("/invoices/{$invoice->id}")->assertSessionHas('error');
        $this->post("/invoices/{$invoice->id}/issue")->assertSessionHas('error');

        foreach (['/invoices', "/invoices/{$invoice->id}", "/invoices/{$invoice->id}/print", '/invoices/export', "/customers/{$customer->id}"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get("/invoices/{$invoice->id}/print")->assertSee('cent dix-huit mille', false);
    }

    public function test_counter_sale_invoice_moves_stock_and_credit_note_restocks(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['name' => 'Huile 5 L', 'sale_price' => 6500, 'tax_rate' => 18]);
        $warehouse = Warehouse::where('is_default', true)->firstOrFail();
        app(StockService::class)->record($product, $warehouse, StockMovementType::In, 10);

        $this->get('/invoices/create')->assertOk();
        $this->post('/invoices', [
            'customer_id' => $customer->id, 'issued_on' => '2026-12-11', 'warehouse_id' => $warehouse->id,
            'lines' => [['product_id' => $product->id, 'quantity' => '4', 'unit_price' => '6 500', 'tax_rate' => '18']],
        ])->assertSessionHasNoErrors();
        $invoice = Invoice::firstOrFail();
        $this->assertEquals(10, app(StockService::class)->quantity($product, $warehouse)); // brouillon : pas de mouvement

        // Modification du brouillon
        $this->put("/invoices/{$invoice->id}", [
            'customer_id' => $customer->id, 'issued_on' => '2026-12-11', 'warehouse_id' => $warehouse->id,
            'lines' => [['product_id' => $product->id, 'quantity' => '3', 'unit_price' => '6500', 'tax_rate' => '18']],
        ])->assertSessionHasNoErrors();
        $this->assertEquals(23010, (float) $invoice->fresh()->total);

        $this->post("/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();
        $invoice->refresh();
        $this->assertTrue($invoice->stock_moved);
        $this->assertEquals(7, app(StockService::class)->quantity($product, $warehouse));

        // Annulation par avoir : stock remis, facture annulée
        $this->post("/invoices/{$invoice->id}/cancel", ['reason' => 'Erreur de client'])->assertRedirect();
        $this->assertSame(InvoiceStatus::Cancelled, $invoice->fresh()->status);
        $credit = Invoice::ofKind(InvoiceKind::CreditNote)->firstOrFail();
        $this->assertSame('AV-2026-00001', $credit->number);
        $this->assertSame($invoice->id, $credit->credited_invoice_id);
        $this->assertEquals(23010, (float) $credit->total);
        $this->assertSame('Imputé', $credit->statusLabel());
        $this->assertEquals(10, app(StockService::class)->quantity($product, $warehouse));
        $this->assertEquals(0, $customer->balance());

        $this->get("/invoices/{$credit->id}")->assertOk()->assertSee($invoice->number);
        $this->get("/invoices/{$credit->id}/print")->assertOk()->assertSee('Facture d&#039;avoir', false);
        $this->post("/invoices/{$credit->id}/cancel")->assertSessionHas('error');
        $this->post("/invoices/{$invoice->id}/cancel")->assertSessionHas('error');
    }

    public function test_issue_fails_without_stock_and_numbers_stay_sequential(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::where('is_default', true)->firstOrFail();

        $this->post('/invoices', ['customer_id' => $customer->id, 'issued_on' => '2026-12-11', 'warehouse_id' => $warehouse->id,
            'lines' => [['product_id' => $product->id, 'quantity' => '2', 'unit_price' => '100']]]);
        $first = Invoice::firstOrFail();
        $this->post("/invoices/{$first->id}/issue")->assertSessionHasErrors('quantity');
        $this->assertTrue($first->fresh()->isDraft());
        $this->assertNull($first->fresh()->number);

        $this->post('/invoices', ['customer_id' => $customer->id, 'issued_on' => '2026-12-11',
            'lines' => [['description' => 'Service', 'quantity' => '1', 'unit_price' => '100']]]);
        $second = Invoice::latest('id')->firstOrFail();
        $this->post("/invoices/{$second->id}/issue")->assertSessionHasNoErrors();
        $this->assertSame('FAC-2026-00001', $second->fresh()->number); // pas de trou malgré l'échec

        // Un brouillon se supprime
        $this->delete("/invoices/{$first->id}")->assertRedirect('/invoices');
        $this->assertNull(Invoice::find($first->id));
    }

    public function test_zero_invoice_cannot_be_issued(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $customer = Customer::factory()->create();
        $this->post('/invoices', ['customer_id' => $customer->id, 'issued_on' => '2026-12-11',
            'lines' => [['description' => 'Gratuit', 'quantity' => '1', 'unit_price' => '0']]]);
        $invoice = Invoice::firstOrFail();
        $this->post("/invoices/{$invoice->id}/issue")->assertSessionHas('error');
    }

    public function test_permissions_and_isolation(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Seller);
        $customer = Customer::factory()->create();
        $this->post('/invoices', ['customer_id' => $customer->id, 'issued_on' => '2026-12-11',
            'lines' => [['description' => 'Service', 'quantity' => '1', 'unit_price' => '100']]]);
        $invoice = Invoice::firstOrFail();

        // Lecteur : consultation seulement
        $this->actingAsMember(CompanyRole::Viewer, $company);
        $this->get("/invoices/{$invoice->id}")->assertOk();
        $this->post("/invoices/{$invoice->id}/issue")->assertForbidden();
        $this->post('/invoices', [])->assertForbidden();

        // Magasinier : pas de ventes
        $this->actingAsMember(CompanyRole::Storekeeper, $company);
        $this->get('/invoices')->assertForbidden();

        // Autre entreprise
        $this->actingAsMember(CompanyRole::Owner, Company::factory()->create());
        $this->get("/invoices/{$invoice->id}")->assertNotFound();

        // Un client d'une autre entreprise est refusé
        $this->post('/invoices', ['customer_id' => $customer->id, 'issued_on' => '2026-12-11',
            'lines' => [['description' => 'X', 'quantity' => '1', 'unit_price' => '1']]])->assertSessionHasErrors('customer_id');
    }

    public function test_overdue_badge_and_filter(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();
        $this->post('/invoices', ['customer_id' => $customer->id, 'issued_on' => '2026-10-01', 'due_on' => '2026-10-31',
            'lines' => [['description' => 'Ancien', 'quantity' => '1', 'unit_price' => '1000']]]);
        $invoice = Invoice::firstOrFail();
        $this->post("/invoices/{$invoice->id}/issue");

        $this->assertTrue($invoice->fresh()->isOverdue());
        $this->get('/invoices?status=overdue')->assertOk()->assertSee($invoice->fresh()->number)->assertSee('En retard');
        $this->get('/dashboard')->assertOk()->assertSee('facture(s) en retard de paiement');
    }
}
