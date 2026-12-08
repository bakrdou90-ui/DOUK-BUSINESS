<?php

namespace Tests\Feature\Inventory;

use App\Models\Company;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_created_without_options_tracks_stock_by_default(): void
    {
        $company = Company::factory()->create();
        $this->useCompany($company);

        $product = Product::create(['name' => 'Simple']);

        $this->assertTrue($product->track_stock);
        $this->assertTrue($product->is_active);
    }

    public function test_demo_seeder_runs_once_without_touching_existing_data(): void
    {
        User::factory()->superAdmin()->create();
        $existing = Company::factory()->create(['name' => 'Ma vraie société']);

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, Company::where('slug', 'douk-demo')->count());
        $this->assertSame(8, Product::withoutGlobalScope('company')->count());
        $this->assertGreaterThan(7, StockMovement::withoutGlobalScope('company')->count());
        $this->assertSame('Ma vraie société', $existing->fresh()->name);
    }
}
