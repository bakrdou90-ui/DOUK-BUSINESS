<?php

namespace Tests\Feature\Inventory;

use App\Enums\CompanyRole;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_is_created_with_auto_sku_and_initial_stock(): void
    {
        [$user, $company] = $this->actingAsMember(CompanyRole::Owner);

        $response = $this->post('/products', [
            'name' => 'Riz parfumé 25 kg',
            'type' => 'product',
            'unit' => 'sac',
            'purchase_price' => '12 500',
            'sale_price' => '15000',
            'tax_rate' => '18',
            'min_stock' => '10',
            'track_stock' => 1,
            'is_active' => 1,
            'initial_stock' => '40,5',
        ])->assertSessionHasNoErrors();

        $product = Product::where('name', 'Riz parfumé 25 kg')->firstOrFail();
        $response->assertRedirect("/products/{$product->id}");

        $this->assertSame('PRD-00001', $product->sku);
        $this->assertSame($company->id, $product->company_id);
        $this->assertSame('12500.00', $product->purchase_price);
        $this->assertEquals(40.5, $product->stockTotal());

        $movement = StockMovement::where('product_id', $product->id)->firstOrFail();
        $this->assertSame($user->id, $movement->user_id);
        $this->assertSame('Stock initial', $movement->note);

        $this->get("/products/{$product->id}")->assertOk()->assertSee('40,5 sac')->assertSee('15 000 XOF');
    }

    public function test_service_never_tracks_stock(): void
    {
        $this->actingAsMember(CompanyRole::Owner);

        $this->post('/products', [
            'name' => 'Installation', 'type' => 'service', 'unit' => 'heure',
            'sale_price' => 5000, 'track_stock' => 1, 'initial_stock' => 10,
        ])->assertSessionHasNoErrors();

        $service = Product::where('name', 'Installation')->firstOrFail();
        $this->assertFalse($service->track_stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_sku_is_unique_per_company_only(): void
    {
        [, $companyA] = $this->actingAsMember(CompanyRole::Owner);
        Product::factory()->create(['company_id' => $companyA->id, 'sku' => 'ABC-1']);

        $this->post('/products', ['name' => 'Doublon', 'type' => 'product', 'unit' => 'u', 'sale_price' => 1, 'sku' => 'abc-1'])
            ->assertSessionHasErrors('sku');

        [, $companyB] = $this->actingAsMember(CompanyRole::Owner);
        $this->post('/products', ['name' => 'Autre société', 'type' => 'product', 'unit' => 'u', 'sale_price' => 1, 'sku' => 'ABC-1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Product::withoutGlobalScope('company')->where('company_id', $companyB->id)->where('sku', 'ABC-1')->exists());
    }

    public function test_data_is_isolated_between_companies(): void
    {
        $other = Company::factory()->create();
        $foreignProduct = Product::factory()->create(['company_id' => $other->id, 'name' => 'Produit secret']);

        $this->actingAsMember(CompanyRole::Owner);

        $this->get('/products')->assertOk()->assertDontSee('Produit secret');
        $this->get("/products/{$foreignProduct->id}")->assertNotFound();
        $this->put("/products/{$foreignProduct->id}", ['name' => 'Piraté'])->assertNotFound();
        $this->assertSame('Produit secret', $foreignProduct->fresh()->name);
    }

    public function test_category_from_another_company_is_rejected(): void
    {
        $other = Company::factory()->create();
        $this->useCompany($other);
        $foreignCategory = Category::create(['name' => 'Étrangère']);

        $this->actingAsMember(CompanyRole::Owner);

        $this->post('/products', ['name' => 'X', 'type' => 'product', 'unit' => 'u', 'sale_price' => 1, 'category_id' => $foreignCategory->id])
            ->assertSessionHasErrors('category_id');
    }

    public function test_permissions_on_products(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Seller);
        $product = Product::factory()->create(['company_id' => $company->id]);

        $this->get('/products')->assertOk();
        $this->get("/products/{$product->id}")->assertOk();
        $this->get('/products/create')->assertForbidden();
        $this->post('/products', ['name' => 'X'])->assertForbidden();
        $this->delete("/products/{$product->id}")->assertForbidden();
    }

    public function test_product_with_stock_cannot_be_archived(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $this->post('/products', ['name' => 'Huile', 'type' => 'product', 'unit' => 'litre', 'sale_price' => 1000, 'track_stock' => 1, 'initial_stock' => 5]);
        $product = Product::where('name', 'Huile')->firstOrFail();

        $this->delete("/products/{$product->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($product);

        $empty = Product::factory()->create(['company_id' => $company->id]);
        $this->delete("/products/{$empty->id}")->assertRedirect('/products');
        $this->assertSoftDeleted($empty);
    }

    public function test_low_stock_filter_and_dashboard_alert(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        Product::factory()->create(['company_id' => $company->id, 'name' => 'Sucre en alerte', 'min_stock' => 5]);
        $this->followingRedirects()->post('/products', ['name' => 'Farine bien stockée', 'type' => 'product', 'unit' => 'sac', 'sale_price' => 1, 'min_stock' => 2, 'track_stock' => 1, 'is_active' => 1, 'initial_stock' => 50]);

        $this->get('/products?filter=low')->assertOk()->assertSee('Sucre en alerte')->assertDontSee('Farine bien stockée');
        $this->get('/dashboard')->assertOk()->assertSee('Sucre en alerte');
    }

    public function test_categories_crud(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);

        $this->post('/categories', ['name' => 'Alimentation'])->assertSessionHasNoErrors();
        $this->post('/categories', ['name' => 'Alimentation'])->assertSessionHasErrors('name');

        $category = Category::where('name', 'Alimentation')->firstOrFail();
        Product::factory()->create(['company_id' => $company->id, 'category_id' => $category->id]);

        $this->delete("/categories/{$category->id}")->assertSessionHas('error');
        $this->get('/categories')->assertOk()->assertSee('Alimentation');
    }

    public function test_new_warehouse_can_become_default(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);

        $this->post('/warehouses', ['name' => 'Magasin Plateau', 'code' => 'plat', 'is_default' => 1, 'is_active' => 1])->assertRedirect('/warehouses');

        $this->assertSame(1, Warehouse::where('company_id', $company->id)->where('is_default', true)->count());
        $this->assertSame('PLAT', Warehouse::where('is_default', true)->value('code'));
    }

    public function test_viewer_has_read_only_access(): void
    {
        $this->actingAsMember(CompanyRole::Viewer);

        $this->get('/warehouses')->assertOk();
        $this->get('/warehouses/create')->assertForbidden();
        $this->get('/stock/movements')->assertOk();
        $this->get('/stock/movements/create')->assertForbidden();
    }
}
