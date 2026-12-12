<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_records_of_the_active_company_only(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        Customer::factory()->create(['name' => 'Boutique Ndiaye']);
        Supplier::factory()->create(['name' => 'Ndiaye Distribution']);
        Product::factory()->create(['company_id' => $company->id, 'name' => 'Riz Ndiaye 25 kg']);
        Employee::factory()->create(['last_name' => 'Ndiaye', 'first_name' => 'Awa']);

        // Même nom dans une autre entreprise : jamais affiché
        $other = Company::factory()->create();
        $this->useCompany($other);
        Customer::factory()->create(['name' => 'Ndiaye Concurrent']);
        $this->useCompany($company);

        $this->get('/search?q=ndiaye')->assertOk()
            ->assertSee('Boutique Ndiaye')->assertSee('Ndiaye Distribution')->assertSee('Riz Ndiaye 25 kg')->assertSee('Awa Ndiaye')
            ->assertSee('Clients')->assertSee('Fournisseurs')->assertSee('Produits')->assertSee('Personnel')
            ->assertDontSee('Ndiaye Concurrent');

        $this->get('/search?q=zzzz')->assertOk()->assertSee('Aucun résultat');
        $this->get('/search?q=n')->assertOk()->assertSee('au moins 2 caractères');
        $this->get('/dashboard')->assertSee('data-global-search', false);
    }

    public function test_single_result_opens_the_record_and_permissions_are_respected(): void
    {
        $this->actingAsMember(CompanyRole::Storekeeper);
        $customer = Customer::factory()->create(['name' => 'Client Secret']);
        $product = Product::factory()->create(['company_id' => $customer->company_id, 'name' => 'Ciment CPJ 45']);

        // Le magasinier ne voit pas les clients
        $this->get('/search?q=secret&direct=0')->assertOk()->assertDontSee('Client Secret');
        // Un seul résultat : ouverture directe
        $this->get('/search?q=CPJ')->assertRedirect(route('products.show', $product));
    }

    public function test_suggestions_are_returned_as_json(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create(['name' => 'Boutique Ndiaye']);

        $this->getJson('/search/suggest?q=ndia')->assertOk()
            ->assertJsonPath('groups.0.label', 'Clients')
            ->assertJsonPath('groups.0.items.0.title', 'Boutique Ndiaye')
            ->assertJsonPath('groups.0.items.0.url', route('customers.show', $customer));
        $this->getJson('/search/suggest?q=n')->assertOk()->assertJsonCount(0, 'groups');
    }

    public function test_like_wildcards_are_escaped(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        Customer::factory()->create(['name' => 'Alpha']);

        $this->get('/search?q=%25%25&direct=0')->assertOk()->assertDontSee('Alpha');
    }
}
