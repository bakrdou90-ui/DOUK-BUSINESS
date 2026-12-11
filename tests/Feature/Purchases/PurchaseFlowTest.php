<?php

namespace Tests\Feature\Purchases;

use App\Enums\CompanyRole;
use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\PurchaseStatus;
use App\Enums\StockMovementType;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Receipt;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    private Product $cement;

    private Warehouse $warehouse;

    private function confirmedOrder(): PurchaseOrder
    {
        $supplier = Supplier::factory()->create(['name' => 'Ciments du Sahel', 'payment_terms' => 30]);
        $this->cement = Product::factory()->create(['name' => 'Ciment 50 kg', 'unit' => 'sac', 'purchase_price' => 3500]);
        $this->warehouse = Warehouse::where('is_default', true)->firstOrFail();

        $this->post('/purchases/orders', [
            'supplier_id' => $supplier->id, 'ordered_on' => '2026-12-10', 'warehouse_id' => $this->warehouse->id,
            'lines' => [
                ['product_id' => $this->cement->id, 'quantity' => '100', 'unit_price' => '4 000', 'discount_rate' => '5', 'tax_rate' => '18'],
                ['description' => 'Transport', 'quantity' => '1', 'unit_price' => '25000', 'tax_rate' => '0'],
                ['description' => '', 'quantity' => '', 'unit_price' => ''], // ligne vide ignorée
            ],
        ])->assertSessionHasNoErrors();

        $order = PurchaseOrder::firstOrFail();
        $this->assertSame('BCF-2026-00001', $order->number);
        $this->assertEquals(380000 + 68400 + 25000, (float) $order->total);

        $this->post("/purchases/orders/{$order->id}/confirm")->assertSessionHasNoErrors();

        return $order->fresh('lines');
    }

    public function test_purchase_order_receipt_moves_stock_at_net_cost_and_updates_purchase_price(): void
    {
        $this->actingAsMember(CompanyRole::Manager);
        $order = $this->confirmedOrder();
        $this->assertSame(PurchaseStatus::Confirmed, $order->status);
        [$cementLine, $transportLine] = $order->lines;

        $this->get("/purchases/orders/{$order->id}/edit")->assertRedirect();
        $this->get("/purchases/orders/{$order->id}/receive")->assertOk()->assertSee('Ciment 50 kg');

        $this->post("/purchases/orders/{$order->id}/receive", [
            'warehouse_id' => $this->warehouse->id, 'received_on' => '2026-12-11', 'delivery_note' => 'BL-778',
            'quantities' => [$cementLine->id => '60', $transportLine->id => '0'],
        ])->assertSessionHasNoErrors();

        $receipt = Receipt::firstOrFail();
        $this->assertSame('BR-2026-00001', $receipt->number);
        $this->assertSame(PurchaseStatus::PartiallyReceived, $order->fresh()->status);
        $this->assertEquals(60, app(StockService::class)->quantity($this->cement, $this->warehouse));
        $this->assertEquals(3800, (float) $this->cement->fresh()->purchase_price); // 4000 - 5 %
        $movement = StockMovement::firstOrFail();
        $this->assertSame(StockMovementType::In, $movement->type);
        $this->assertEquals(3800, (float) $movement->unit_cost);
        $this->assertSame('BR-2026-00001', $movement->reference);

        // Trop reçu : refusé
        $this->post("/purchases/orders/{$order->id}/receive", [
            'warehouse_id' => $this->warehouse->id, 'received_on' => '2026-12-11', 'quantities' => [$cementLine->id => '41'],
        ])->assertSessionHasErrors("quantities.{$cementLine->id}");

        // Le reste
        $this->post("/purchases/orders/{$order->id}/receive", [
            'warehouse_id' => $this->warehouse->id, 'received_on' => '2026-12-11',
            'quantities' => [$cementLine->id => '40', $transportLine->id => '1'],
        ])->assertSessionHasNoErrors();
        $this->assertSame(PurchaseStatus::Received, $order->fresh()->status);
        $this->assertEquals(100, app(StockService::class)->quantity($this->cement, $this->warehouse));

        // Une commande reçue ne s'annule plus
        $this->post("/purchases/orders/{$order->id}/cancel")->assertSessionHas('error');

        // Annulation de la première réception : stock retiré, commande à nouveau partielle
        $this->post("/purchases/receipts/{$receipt->id}/cancel")->assertSessionHasNoErrors();
        $this->assertTrue($receipt->fresh()->isCancelled());
        $this->assertEquals(40, app(StockService::class)->quantity($this->cement, $this->warehouse));
        $this->assertSame(PurchaseStatus::PartiallyReceived, $order->fresh()->status);

        foreach (['/purchases/orders', "/purchases/orders/{$order->id}", "/purchases/orders/{$order->id}/print",
            '/purchases/receipts', "/purchases/receipts/{$receipt->id}", "/purchases/receipts/{$receipt->id}/print",
            '/purchases/orders/export', '/purchases/orders/create', "/suppliers/{$order->supplier_id}"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_cancelling_receipt_fails_when_stock_already_consumed(): void
    {
        $this->actingAsMember(CompanyRole::Manager);
        $order = $this->confirmedOrder();
        $line = $order->lines->first();
        $this->post("/purchases/orders/{$order->id}/receive", [
            'warehouse_id' => $this->warehouse->id, 'received_on' => '2026-12-11', 'quantities' => [$line->id => '10'],
        ]);
        app(StockService::class)->record($this->cement, $this->warehouse, StockMovementType::Out, 8);

        $receipt = Receipt::firstOrFail();
        $this->post("/purchases/receipts/{$receipt->id}/cancel")->assertSessionHasErrors('quantity');
        $this->assertFalse($receipt->fresh()->isCancelled());
        $this->assertEquals(10, (float) $line->fresh()->received_quantity);
    }

    public function test_supplier_invoice_from_purchase_order(): void
    {
        $this->actingAsMember(CompanyRole::Manager);
        $order = $this->confirmedOrder();

        $this->post("/purchases/orders/{$order->id}/invoice")->assertRedirect();
        $invoice = Invoice::firstOrFail();
        $this->assertSame(InvoiceKind::Supplier, $invoice->kind);
        $this->assertNull($invoice->number);
        $this->assertEquals((float) $order->total, (float) $invoice->total);

        // Une seule facture active par commande
        $this->post("/purchases/orders/{$order->id}/invoice")->assertSessionHas('error');

        // Le n° du fournisseur est obligatoire
        $payload = [
            'supplier_id' => $order->supplier_id, 'issued_on' => '2026-12-12',
            'lines' => $invoice->lines->map->only(['product_id', 'description', 'quantity', 'unit_price', 'discount_rate', 'tax_rate'])->all(),
        ];
        $this->put("/purchases/invoices/{$invoice->id}", $payload)->assertSessionHasErrors('reference');
        $this->put("/purchases/invoices/{$invoice->id}", [...$payload, 'reference' => 'FS-2026-118'])->assertSessionHasNoErrors();

        $this->post("/purchases/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();
        $invoice->refresh();
        $this->assertSame('FF-2026-00001', $invoice->number);
        $this->assertSame(InvoiceStatus::Issued, $invoice->status);
        $this->assertSame('2027-01-11', $invoice->due_on->toDateString()); // 30 jours
        $this->assertEquals((float) $invoice->total, $order->supplier->fresh()->balance());

        // Une facture fournisseur ne s'affiche pas sous /invoices
        $this->get("/invoices/{$invoice->id}")->assertNotFound();
        $this->get("/purchases/invoices/{$invoice->id}")->assertOk()->assertSee('FS-2026-118');
        $this->get('/purchases/invoices')->assertOk()->assertSee('FF-2026-00001');

        $this->post("/purchases/invoices/{$invoice->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame(InvoiceStatus::Cancelled, $invoice->fresh()->status);
        $this->assertSame(0, Invoice::ofKind(InvoiceKind::CreditNote)->count());
    }

    public function test_seller_cannot_access_purchases_and_other_company_is_isolated(): void
    {
        [$user, $company] = $this->actingAsMember(CompanyRole::Manager);
        $order = $this->confirmedOrder();

        // Autre entreprise : 404
        [, $other] = $this->actingAsMember(CompanyRole::Owner, Company::factory()->create());
        $this->get("/purchases/orders/{$order->id}")->assertNotFound();
        $this->post("/purchases/orders/{$order->id}/cancel")->assertNotFound();

        // Vendeur : pas d'accès aux achats
        $this->actingAsMember(CompanyRole::Seller, $company);
        $this->get('/purchases/orders')->assertForbidden();
        $this->get('/purchases/invoices')->assertForbidden();
        $this->post("/purchases/orders/{$order->id}/receive", ['warehouse_id' => $this->warehouse->id, 'received_on' => '2026-12-11', 'quantities' => []])->assertForbidden();

        // Magasinier : lecture seule
        $this->actingAsMember(CompanyRole::Storekeeper, $company);
        $this->get('/purchases/orders')->assertOk();
        $this->post('/purchases/orders', ['supplier_id' => $order->supplier_id, 'ordered_on' => '2026-12-10', 'lines' => [['description' => 'X', 'quantity' => 1, 'unit_price' => 1]]])->assertForbidden();
    }

    public function test_inactive_supplier_is_refused(): void
    {
        $this->actingAsMember(CompanyRole::Manager);
        $supplier = Supplier::factory()->create(['is_active' => false]);
        $this->post('/purchases/orders', ['supplier_id' => $supplier->id, 'ordered_on' => '2026-12-10', 'lines' => [['description' => 'X', 'quantity' => 1, 'unit_price' => 1]]])
            ->assertSessionHasErrors('supplier_id');
        $this->assertSame(0, PurchaseOrder::count());
    }

    public function test_supplier_with_orders_cannot_be_archived(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $order = $this->confirmedOrder();
        $this->delete("/suppliers/{$order->supplier_id}")->assertSessionHas('error');
        $this->assertNotNull(Supplier::find($order->supplier_id));
    }
}
