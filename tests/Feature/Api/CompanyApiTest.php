<?php

namespace Tests\Feature\Api;

use App\Enums\CompanyRole;
use App\Enums\StockMovementType;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_app_lists_companies_and_products(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->withMember($user, CompanyRole::Seller)->create(['name' => 'Boutique Douk']);
        $this->useCompany($company);
        $product = Product::factory()->create(['company_id' => $company->id, 'name' => 'Savon', 'barcode' => '6001234']);
        app(StockService::class)->record($product, Warehouse::firstOrFail(), StockMovementType::In, 7);
        $token = $user->createToken('android')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/companies')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Boutique Douk')
            ->assertJsonPath('data.0.role', 'seller');

        $this->withToken($token)->withHeader('X-Company-Id', (string) $company->id)
            ->getJson('/api/v1/products?q=6001234')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Savon')
            ->assertJsonPath('data.0.stock_total', 7);

        $this->withToken($token)->withHeader('X-Company-Id', (string) $company->id)
            ->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.stock.0.quantity', 7);
    }

    public function test_company_header_is_required_and_checked(): void
    {
        $user = User::factory()->create();
        Company::factory()->withMember($user)->create();
        $foreign = Company::factory()->create();
        $token = $user->createToken('android')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/products')->assertForbidden();
        $this->withToken($token)->withHeader('X-Company-Id', (string) $foreign->id)->getJson('/api/v1/products')->assertForbidden();
    }
}
