<?php

namespace Tests\Feature\Sales;

use App\Enums\CompanyRole;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_is_created_with_automatic_code(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Seller);

        $this->post('/customers', [
            'name' => 'Boutique Ndiaye', 'type' => 'company', 'phone' => '77 123 45 67', 'city' => 'Dakar',
            'payment_terms' => '15', 'credit_limit' => '500 000', 'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $customer = Customer::where('name', 'Boutique Ndiaye')->firstOrFail();
        $this->assertSame('CLI-00001', $customer->code);
        $this->assertSame($company->id, $customer->company_id);
        $this->assertSame('500000.00', $customer->credit_limit);

        $this->get('/customers')->assertOk()->assertSee('Boutique Ndiaye')->assertSee('CLI-00001');
        $this->get('/customers?q=77 123')->assertOk()->assertSee('Boutique Ndiaye');
        $this->get("/customers/{$customer->id}")->assertOk()->assertSee('500 000 XOF');
    }

    public function test_code_is_unique_per_company(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        Customer::factory()->create(['code' => 'VIP-1']);

        $this->post('/customers', ['name' => 'Doublon', 'type' => 'company', 'code' => 'vip-1'])->assertSessionHasErrors('code');
    }

    public function test_customer_with_documents_cannot_be_archived(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();
        $customer->sales()->create(['type' => 'quote', 'number' => 'DEV-X', 'issued_on' => now()]);

        $this->delete("/customers/{$customer->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($customer);

        $free = Customer::factory()->create();
        $this->delete("/customers/{$free->id}")->assertRedirect('/customers');
        $this->assertSoftDeleted($free);
    }

    public function test_suppliers_have_their_own_numbering_and_permissions(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $this->post('/suppliers', ['name' => 'Grands Moulins', 'type' => 'company', 'payment_terms' => 30, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('FRN-00001', Supplier::firstOrFail()->code);
        $this->get('/suppliers')->assertOk()->assertSee('Grands Moulins');

        // Un vendeur ne voit pas les fournisseurs ; un magasinier les voit sans pouvoir les modifier.
        [, $company] = $this->actingAsMember(CompanyRole::Seller);
        $this->get('/suppliers')->assertForbidden();
        $this->actingAsMember(CompanyRole::Storekeeper, $company);
        $this->get('/customers')->assertForbidden();
    }

    public function test_viewer_cannot_create_customers(): void
    {
        $this->actingAsMember(CompanyRole::Viewer);

        $this->get('/customers')->assertOk();
        $this->get('/customers/create')->assertForbidden();
        $this->post('/customers', ['name' => 'X', 'type' => 'company'])->assertForbidden();
    }

    public function test_export_is_excel_friendly(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        Customer::factory()->create(['name' => 'Société Générale du Sahel']);

        $response = $this->get('/customers/export')->assertOk();
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Société Générale du Sahel', $content);
    }
}
