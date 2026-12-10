<?php

namespace Tests\Feature\Sales;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Isolation des données de vente entre entreprises, sur le web et l'API.
 */
class SalesSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_other_company_documents_are_invisible(): void
    {
        $other = Company::factory()->create();
        $this->useCompany($other);
        $foreignCustomer = Customer::factory()->create();
        $foreignProduct = Product::factory()->create();
        $foreignSale = $foreignCustomer->sales()->create(['type' => 'order', 'number' => 'CMD-X', 'issued_on' => now()]);

        $this->actingAsMember(CompanyRole::Owner);

        $this->get("/customers/{$foreignCustomer->id}")->assertNotFound();
        $this->get("/sales/orders/{$foreignSale->id}")->assertNotFound();
        $this->post("/sales/orders/{$foreignSale->id}/confirm")->assertNotFound();
        $this->get('/sales/orders')->assertOk()->assertDontSee('CMD-X');

        // Client ou produit d'une autre entreprise refusés dans un document
        $mine = Customer::factory()->create();
        $this->post('/sales/quotes', [
            'customer_id' => $foreignCustomer->id, 'issued_on' => '2026-12-10',
            'lines' => [['product_id' => $foreignProduct->id, 'quantity' => 1, 'unit_price' => 1]],
        ])->assertSessionHasErrors(['customer_id', 'lines.0.product_id']);

        $this->post('/sales/quotes', [
            'customer_id' => $mine->id, 'issued_on' => '2026-12-10',
            'lines' => [['product_id' => $foreignProduct->id, 'quantity' => 1, 'unit_price' => 1]],
        ])->assertSessionHasErrors('lines.0.product_id');

        $this->assertSame(0, Sale::count());
    }

    public function test_api_lists_customers_and_sales_of_the_selected_company_only(): void
    {
        [$user, $company] = $this->actingAsMember(CompanyRole::Seller);
        Customer::factory()->create(['name' => 'Client visible']);
        $customer = Customer::factory()->create(['name' => 'Autre client']);
        $sale = $customer->sales()->create(['type' => 'quote', 'number' => 'DEV-2026-00001', 'issued_on' => now(), 'total' => 1180]);

        $other = Company::factory()->create();
        $this->useCompany($other);
        Customer::factory()->create(['name' => 'Client caché']);

        Sanctum::actingAs($user);
        $headers = ['X-Company-Id' => $company->id, 'Accept' => 'application/json'];

        $this->getJson('/api/v1/customers?q=visible', $headers)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Client visible');
        $this->getJson('/api/v1/customers', $headers)->assertOk()->assertJsonMissing(['name' => 'Client caché']);

        $this->getJson('/api/v1/sales?type=quote', $headers)->assertOk()->assertJsonPath('data.0.number', 'DEV-2026-00001');
        $this->getJson("/api/v1/sales/{$sale->id}", $headers)->assertOk()->assertJsonPath('data.total', 1180);

        $this->postJson('/api/v1/customers', ['name' => 'Nouveau client terrain', 'type' => 'individual', 'phone' => '77 000 00 00'], $headers)
            ->assertCreated()->assertJsonPath('data.code', 'CLI-00003');
        $this->postJson('/api/v1/customers', ['type' => 'individual'], $headers)->assertUnprocessable()->assertJsonValidationErrors('name');
    }
}
