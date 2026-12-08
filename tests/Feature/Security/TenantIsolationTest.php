<?php

namespace Tests\Feature\Security;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie l'isolation entre entreprises dans les conditions réelles :
 * aucune entreprise n'est préchargée en mémoire avant la requête.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Product $foreignProduct;

    private Warehouse $foreignWarehouse;

    private CompanyMembership $foreignMembership;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Company::factory()->withMember($this->user, CompanyRole::Owner)->create();

        $otherOwner = User::factory()->create();
        $other = Company::factory()->withMember($otherOwner, CompanyRole::Owner)->create();
        $this->foreignProduct = Product::factory()->create(['company_id' => $other->id, 'name' => 'Secret']);
        $this->foreignWarehouse = Warehouse::withoutGlobalScope('company')->where('company_id', $other->id)->firstOrFail();
        $this->foreignMembership = CompanyMembership::where('user_id', $otherOwner->id)->firstOrFail();

        // Simule une requête neuve : rien en mémoire.
        app(CurrentCompany::class)->set(null);
        $this->actingAs($this->user->fresh());
    }

    public function test_foreign_records_are_not_found_through_urls(): void
    {
        $this->get("/products/{$this->foreignProduct->id}")->assertNotFound();
        $this->get("/products/{$this->foreignProduct->id}/edit")->assertNotFound();
        $this->delete("/products/{$this->foreignProduct->id}")->assertNotFound();
        $this->get("/warehouses/{$this->foreignWarehouse->id}/edit")->assertNotFound();
        $this->get("/members/{$this->foreignMembership->id}/edit")->assertNotFound();
        $this->assertNotSoftDeleted($this->foreignProduct);
    }

    public function test_foreign_records_are_not_found_through_the_api(): void
    {
        $token = $this->user->createToken('test')->plainTextToken;
        $companyId = $this->user->fresh()->current_company_id;
        app(CurrentCompany::class)->set(null);

        $this->withToken($token)->withHeader('X-Company-Id', (string) $companyId)
            ->getJson("/api/v1/products/{$this->foreignProduct->id}")
            ->assertNotFound();
    }

    public function test_foreign_ids_are_rejected_in_forms(): void
    {
        $this->post('/stock/movements', [
            'product_id' => $this->foreignProduct->id, 'warehouse_id' => $this->foreignWarehouse->id, 'type' => 'in', 'quantity' => 5,
        ])->assertSessionHasErrors(['product_id', 'warehouse_id']);
    }
}
