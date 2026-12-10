<?php

namespace Tests\Feature\Sales;

use App\Enums\CompanyRole;
use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private Product $rice;

    private Product $service;

    private Warehouse $warehouse;

    private function confirmedOrder(): Sale
    {
        $customer = Customer::factory()->create(['name' => 'Boutique Ndiaye']);
        $this->rice = Product::factory()->create(['name' => 'Riz 25 kg', 'unit' => 'sac']);
        $this->service = Product::factory()->create(['name' => 'Livraison', 'type' => 'service', 'track_stock' => false]);
        $this->warehouse = Warehouse::where('is_default', true)->firstOrFail();
        app(StockService::class)->record($this->rice, $this->warehouse, StockMovementType::In, 30);

        $this->post('/sales/orders', [
            'customer_id' => $customer->id, 'issued_on' => '2026-12-10', 'warehouse_id' => $this->warehouse->id,
            'lines' => [
                ['product_id' => $this->rice->id, 'quantity' => '20', 'unit_price' => '15000', 'tax_rate' => '18'],
                ['product_id' => $this->service->id, 'quantity' => '1', 'unit_price' => '2000', 'tax_rate' => '0'],
            ],
        ])->assertSessionHasNoErrors();

        $order = Sale::ofType(SaleType::Order)->firstOrFail();
        $this->post("/sales/orders/{$order->id}/confirm")->assertSessionHasNoErrors();

        return $order->fresh('lines');
    }

    public function test_draft_order_cannot_be_delivered(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $customer = Customer::factory()->create();
        $this->post('/sales/orders', ['customer_id' => $customer->id, 'issued_on' => '2026-12-10', 'lines' => [['description' => 'A', 'quantity' => 1, 'unit_price' => 5]]]);
        $order = Sale::firstOrFail();

        $this->get("/sales/orders/{$order->id}/deliver")->assertRedirect("/sales/orders/{$order->id}");
        $this->post("/sales/orders/{$order->id}/deliver", ['warehouse_id' => Warehouse::first()->id, 'delivered_on' => '2026-12-10', 'quantities' => [$order->lines()->first()->id => 1]])
            ->assertSessionHas('error');
        $this->assertSame(0, Delivery::count());
    }

    public function test_partial_then_full_delivery_moves_stock(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $order = $this->confirmedOrder();
        $this->assertSame(SaleStatus::Confirmed, $order->status);
        [$riceLine, $serviceLine] = $order->lines;

        // Confirmée : plus modifiable
        $this->get("/sales/orders/{$order->id}/edit")->assertRedirect();

        $this->get("/sales/orders/{$order->id}/deliver")->assertOk()->assertSee('Riz 25 kg');

        // Livraison partielle : 12 sacs, le service plus tard
        $this->post("/sales/orders/{$order->id}/deliver", [
            'warehouse_id' => $this->warehouse->id, 'delivered_on' => '2026-12-10', 'carrier' => 'Modou',
            'quantities' => [$riceLine->id => '12', $serviceLine->id => '0'],
        ])->assertSessionHasNoErrors();

        $delivery = Delivery::firstOrFail();
        $this->assertStringStartsWith('BL-', $delivery->number);
        $this->assertSame(SaleStatus::PartiallyDelivered, $order->fresh()->status);
        $this->assertEquals(18, $this->rice->stockTotal());

        $movement = StockMovement::where('type', StockMovementType::Out)->firstOrFail();
        $this->assertSame($delivery->number, $movement->reference);
        $this->assertSame(Delivery::class, $movement->source_type);
        $this->assertSame($delivery->id, $movement->source_id);

        // Impossible de livrer plus que le reste (8)
        $this->post("/sales/orders/{$order->id}/deliver", [
            'warehouse_id' => $this->warehouse->id, 'delivered_on' => '2026-12-10', 'quantities' => [$riceLine->id => '9'],
        ])->assertSessionHasErrors("quantities.{$riceLine->id}");

        // Reste : 8 sacs + le service
        $this->post("/sales/orders/{$order->id}/deliver", [
            'warehouse_id' => $this->warehouse->id, 'delivered_on' => '2026-12-11', 'quantities' => [$riceLine->id => '8', $serviceLine->id => '1'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(SaleStatus::Delivered, $order->fresh()->status);
        $this->assertEquals(10, $this->rice->stockTotal());
        $this->assertSame(2, Delivery::count());

        // Commande livrée : ni livrable ni annulable
        $this->post("/sales/orders/{$order->id}/cancel")->assertSessionHas('error');

        $this->get("/sales/deliveries/{$delivery->id}")->assertOk()->assertSee('Modou');
        $this->get("/sales/deliveries/{$delivery->id}/print")->assertOk()->assertSee('Bon de livraison')->assertSee('12 sac');
        $this->get('/sales/deliveries')->assertOk()->assertSee($delivery->number);
    }

    public function test_delivery_is_refused_when_stock_is_insufficient(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $order = $this->confirmedOrder();
        $shop = Warehouse::create(['name' => 'Boutique', 'code' => 'BTQ']);

        // Le dépôt « Boutique » est vide : rien n'est enregistré
        $this->post("/sales/orders/{$order->id}/deliver", [
            'warehouse_id' => $shop->id, 'delivered_on' => '2026-12-10', 'quantities' => [$order->lines[0]->id => '5'],
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(0, Delivery::count());
        $this->assertSame('0.000', $order->lines[0]->fresh()->delivered_quantity);
        $this->assertSame(SaleStatus::Confirmed, $order->fresh()->status);
    }

    public function test_cancelling_a_delivery_restores_stock_and_order(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $order = $this->confirmedOrder();

        $this->post("/sales/orders/{$order->id}/deliver", [
            'warehouse_id' => $this->warehouse->id, 'delivered_on' => '2026-12-10', 'quantities' => [$order->lines[0]->id => '20', $order->lines[1]->id => '1'],
        ]);
        $delivery = Delivery::firstOrFail();
        $this->assertSame(SaleStatus::Delivered, $order->fresh()->status);
        $this->assertEquals(10, $this->rice->stockTotal());

        $this->post("/sales/deliveries/{$delivery->id}/cancel")->assertSessionHasNoErrors();

        $this->assertTrue($delivery->fresh()->isCancelled());
        $this->assertEquals(30, $this->rice->stockTotal());
        $this->assertSame(SaleStatus::Confirmed, $order->fresh()->status);
        $this->assertSame('0.000', $order->lines[0]->fresh()->delivered_quantity);

        // Déjà annulé : refus ; la commande peut maintenant être annulée
        $this->post("/sales/deliveries/{$delivery->id}/cancel")->assertSessionHas('error');
        $this->post("/sales/orders/{$order->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame(SaleStatus::Cancelled, $order->fresh()->status);
    }

    public function test_order_with_deliveries_cannot_be_cancelled(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $order = $this->confirmedOrder();
        $this->post("/sales/orders/{$order->id}/deliver", [
            'warehouse_id' => $this->warehouse->id, 'delivered_on' => '2026-12-10', 'quantities' => [$order->lines[0]->id => '5'],
        ]);

        $this->post("/sales/orders/{$order->id}/cancel")->assertSessionHas('error');
        $this->assertSame(SaleStatus::PartiallyDelivered, $order->fresh()->status);
    }

    public function test_storekeeper_cannot_deliver_without_sales_rights(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $order = $this->confirmedOrder();

        $this->actingAsMember(CompanyRole::Storekeeper, $company);
        $this->post("/sales/orders/{$order->id}/deliver", [
            'warehouse_id' => $this->warehouse->id, 'delivered_on' => '2026-12-10', 'quantities' => [$order->lines[0]->id => '5'],
        ])->assertForbidden();
    }

    public function test_dashboard_and_menu_show_sales(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $this->confirmedOrder();

        $this->get('/dashboard')->assertOk()->assertSee('Commandes à livrer')->assertSee('Boutique Ndiaye');
        $this->get('/sales/orders')->assertOk()->assertSee('1 commande(s) à livrer', false);
    }
}
