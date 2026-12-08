<?php

namespace Tests\Feature\Inventory;

use App\Enums\CompanyRole;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private Warehouse $main;

    protected function setUp(): void
    {
        parent::setUp();

        [, $company] = $this->actingAsMember(CompanyRole::Storekeeper);
        $this->product = Product::factory()->create(['company_id' => $company->id, 'name' => 'Ciment', 'unit' => 'sac']);
        $this->main = Warehouse::where('company_id', $company->id)->where('is_default', true)->firstOrFail();
    }

    public function test_entry_exit_and_inventory_update_the_balance(): void
    {
        $this->post('/stock/movements', ['product_id' => $this->product->id, 'warehouse_id' => $this->main->id, 'type' => 'in', 'quantity' => '100', 'reference' => 'BL-001'])
            ->assertRedirect("/products/{$this->product->id}");
        $this->post('/stock/movements', ['product_id' => $this->product->id, 'warehouse_id' => $this->main->id, 'type' => 'out', 'quantity' => '30,5'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(69.5, $this->product->stockTotal());

        // Inventaire : 65 comptés → écart de -4,5
        $this->post('/stock/movements', ['product_id' => $this->product->id, 'warehouse_id' => $this->main->id, 'type' => 'adjustment', 'quantity' => '65'])
            ->assertSessionHasNoErrors();

        $this->assertEquals(65, $this->product->stockTotal());
        $last = StockMovement::latest('id')->first();
        $this->assertEquals(-4.5, (float) $last->quantity);
        $this->assertEquals(65, (float) $last->balance_after);
        $this->assertSame(StockMovementType::Adjustment, $last->type);
    }

    public function test_stock_cannot_go_negative(): void
    {
        $this->post('/stock/movements', ['product_id' => $this->product->id, 'warehouse_id' => $this->main->id, 'type' => 'in', 'quantity' => 5]);

        $this->post('/stock/movements', ['product_id' => $this->product->id, 'warehouse_id' => $this->main->id, 'type' => 'out', 'quantity' => 6])
            ->assertSessionHasErrors('quantity');

        $this->assertEquals(5, $this->product->stockTotal());
        $this->assertSame(1, StockMovement::count());
    }

    public function test_quantity_must_be_positive_for_entries(): void
    {
        $this->post('/stock/movements', ['product_id' => $this->product->id, 'warehouse_id' => $this->main->id, 'type' => 'in', 'quantity' => 0])
            ->assertSessionHasErrors('quantity');
    }

    public function test_transfer_between_warehouses(): void
    {
        $second = Warehouse::create(['name' => 'Magasin 2', 'code' => 'MAG2']);
        app(StockService::class)->record($this->product, $this->main, StockMovementType::In, 20);

        $this->post('/stock/transfer', [
            'product_id' => $this->product->id,
            'from_warehouse_id' => $this->main->id,
            'to_warehouse_id' => $second->id,
            'quantity' => 8,
        ])->assertSessionHasNoErrors();

        $service = app(StockService::class);
        $this->assertEquals(12, $service->quantity($this->product, $this->main));
        $this->assertEquals(8, $service->quantity($this->product, $second));
        $this->assertEquals(20, $this->product->stockTotal());

        $this->post('/stock/transfer', [
            'product_id' => $this->product->id, 'from_warehouse_id' => $this->main->id, 'to_warehouse_id' => $this->main->id, 'quantity' => 1,
        ])->assertSessionHasErrors('to_warehouse_id');
    }

    public function test_transfer_is_atomic_when_stock_is_insufficient(): void
    {
        $second = Warehouse::create(['name' => 'Magasin 2', 'code' => 'MAG2']);

        $this->post('/stock/transfer', [
            'product_id' => $this->product->id, 'from_warehouse_id' => $this->main->id, 'to_warehouse_id' => $second->id, 'quantity' => 3,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(0, StockMovement::count());
    }

    public function test_movements_are_immutable(): void
    {
        $movement = app(StockService::class)->record($this->product, $this->main, StockMovementType::In, 10);

        $this->expectException(\LogicException::class);
        $movement->update(['quantity' => 999]);
    }

    public function test_warehouse_of_another_company_is_rejected(): void
    {
        [, $other] = $this->actingAsMember(CompanyRole::Owner);
        $foreignWarehouse = Warehouse::withoutGlobalScope('company')->where('company_id', $other->id)->firstOrFail();

        $this->expectException(ValidationException::class);
        app(StockService::class)->record($this->product, $foreignWarehouse, StockMovementType::In, 1);
    }

    public function test_seller_cannot_move_stock(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Seller);
        $product = Product::factory()->create(['company_id' => $company->id]);

        $this->post('/stock/movements', ['product_id' => $product->id, 'warehouse_id' => 1, 'type' => 'in', 'quantity' => 1])->assertForbidden();
    }

    public function test_movement_history_page(): void
    {
        app(StockService::class)->record($this->product, $this->main, StockMovementType::In, 12, null, 'BL-777');

        $this->get('/stock/movements')->assertOk()->assertSee('Ciment')->assertSee('BL-777');
        $this->get('/stock/movements?type=out')->assertOk()->assertDontSee('BL-777');
    }
}
