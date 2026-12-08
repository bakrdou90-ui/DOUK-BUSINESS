<?php

namespace Tests\Feature;

use App\Enums\CompanyRole;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FinishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_dates_are_shown_in_the_company_timezone(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $company->update(['timezone' => 'Europe/Paris']);
        Carbon::setTestNow(Carbon::parse('2026-07-01 10:00:00', 'UTC'));
        $product = Product::factory()->create(['company_id' => $company->id]);
        app(StockService::class)->record($product, Warehouse::firstOrFail(), StockMovementType::In, 1);
        Carbon::setTestNow();

        // 10:00 UTC = 12:00 à Paris en été
        $this->get('/stock/movements')->assertSee('01/07/2026 12:00');
    }

    public function test_company_timezone_is_validated(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);

        $this->put("/companies/{$company->id}", ['name' => 'X', 'currency' => 'XOF', 'timezone' => 'Mars/Olympus'])->assertSessionHasErrors('timezone');
        $this->put("/companies/{$company->id}", ['name' => 'X', 'currency' => 'XOF', 'timezone' => 'Africa/Abidjan'])->assertSessionHasNoErrors();
        $this->assertSame('Africa/Abidjan', $company->fresh()->timezone);
    }

    public function test_products_can_be_sorted_and_paginated(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        Product::factory()->create(['company_id' => $company->id, 'name' => 'Alpha', 'sale_price' => 900]);
        Product::factory()->create(['company_id' => $company->id, 'name' => 'Zeta', 'sale_price' => 100]);

        $this->get('/products?sort=sale_price&dir=asc')->assertSeeInOrder(['Zeta', 'Alpha']);
        $this->get('/products?sort=name&dir=desc')->assertSeeInOrder(['Zeta', 'Alpha']);
        $this->get('/products?sort=password')->assertOk(); // colonne non autorisée ignorée
        Product::factory()->count(19)->create(['company_id' => $company->id]);
        $this->get('/products')->assertSee('Page 1 sur 2');
        $this->get('/products?per_page=50')->assertDontSee('Page 1 sur 2'); // une seule page : pas de pagination
        $this->get('/products?per_page=7')->assertSee('Page 1 sur 2'); // valeur non proposée → 20
    }

    public function test_onboarding_checklist_appears_then_disappears(): void
    {
        [$user, $company] = $this->actingAsMember(CompanyRole::Owner);

        $this->get('/dashboard')->assertSee('Bien démarrer')->assertSee('0 / 5 étapes');

        $company->update(['tax_id' => 'NIF-1', 'phone' => '770000000']);
        Category::create(['name' => 'Divers']);
        $product = Product::factory()->create(['company_id' => $company->id]);
        app(StockService::class)->record($product, Warehouse::firstOrFail(), StockMovementType::In, 1);
        $company->addMember(User::factory()->create(), CompanyRole::Seller);

        $this->actingAs($user->fresh())->get('/dashboard')->assertDontSee('Bien démarrer');
    }

    public function test_onboarding_is_hidden_for_sellers(): void
    {
        $this->actingAsMember(CompanyRole::Seller);

        $this->get('/dashboard')->assertDontSee('Bien démarrer');
    }

    public function test_low_stock_badge_in_menu(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        Product::factory()->count(2)->create(['company_id' => $company->id, 'min_stock' => 5]);

        $this->get('/dashboard')->assertSee('2 produit(s) en stock bas');
    }
}
