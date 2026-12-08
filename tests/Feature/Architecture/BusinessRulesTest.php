<?php

namespace Tests\Feature\Architecture;

use App\Enums\CompanyRole;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_tracking_cannot_be_disabled_while_stock_remains(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $product = Product::factory()->create(['company_id' => $company->id, 'name' => 'Riz']);
        app(StockService::class)->record($product, Warehouse::firstOrFail(), StockMovementType::In, 3);

        $this->put("/products/{$product->id}", ['name' => 'Riz', 'type' => 'product', 'unit' => 'sac', 'sale_price' => 1, 'track_stock' => 0, 'is_active' => 1])
            ->assertSessionHasErrors('track_stock');
        $this->assertTrue($product->fresh()->track_stock);
    }

    public function test_warehouse_with_stock_cannot_be_deactivated(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $second = Warehouse::create(['name' => 'Annexe', 'code' => 'ANX']);
        $product = Product::factory()->create(['company_id' => $company->id]);
        app(StockService::class)->record($product, $second, StockMovementType::In, 2);

        $this->put("/warehouses/{$second->id}", ['name' => 'Annexe', 'code' => 'ANX', 'is_active' => 0])
            ->assertSessionHasErrors('is_active');
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_navigation_only_shows_permitted_modules(): void
    {
        $this->actingAsMember(CompanyRole::Seller);

        $this->get('/dashboard')->assertOk()
            ->assertSee('Produits')
            ->assertDontSee('Journal d&#039;audit', false)
            ->assertDontSee('Membres et rôles')
            ->assertDontSee('/admin/users');
    }
}
