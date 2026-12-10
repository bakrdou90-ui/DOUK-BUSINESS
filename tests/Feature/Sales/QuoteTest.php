<?php

namespace Tests\Feature\Sales;

use App\Enums\CompanyRole;
use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteTest extends TestCase
{
    use RefreshDatabase;

    private function quotePayload(Customer $customer, Product $product, array $override = []): array
    {
        return array_merge([
            'customer_id' => $customer->id,
            'issued_on' => '2026-12-10',
            'due_on' => '2027-01-10',
            'lines' => [
                ['product_id' => $product->id, 'description' => '', 'quantity' => '10', 'unit_price' => '15 000', 'discount_rate' => '10', 'tax_rate' => '18'],
                ['product_id' => '', 'description' => 'Transport', 'quantity' => '1', 'unit_price' => '2 500,50', 'discount_rate' => '', 'tax_rate' => '0'],
                ['product_id' => '', 'description' => '', 'quantity' => '1', 'unit_price' => ''], // ligne vide ignorée
            ],
        ], $override);
    }

    public function test_quote_is_created_with_server_side_totals(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['name' => 'Riz 25 kg', 'unit' => 'sac']);

        $this->post('/sales/quotes', $this->quotePayload($customer, $product, [
            'subtotal' => 1, 'total' => 1, // valeurs envoyées par le navigateur : ignorées
        ]))->assertSessionHasNoErrors();

        $quote = Sale::with('lines')->firstOrFail();
        $this->assertSame(SaleType::Quote, $quote->type);
        $this->assertSame(SaleStatus::Draft, $quote->status);
        $this->assertSame('DEV-2026-00001', $quote->number);
        $this->assertCount(2, $quote->lines);

        // 10 × 15 000 − 10 % = 135 000 HT ; TVA 18 % = 24 300 ; + transport 2 500,50
        $this->assertSame('Riz 25 kg', $quote->lines[0]->description);
        $this->assertSame('sac', $quote->lines[0]->unit);
        $this->assertSame('135000.00', $quote->lines[0]->total_ht);
        $this->assertSame('24300.00', $quote->lines[0]->tax_amount);
        $this->assertSame('137500.50', $quote->subtotal);
        $this->assertSame('24300.00', $quote->tax_total);
        $this->assertSame('161800.50', $quote->total);

        $this->get("/sales/quotes/{$quote->id}")->assertOk()->assertSee('DEV-2026-00001')->assertSee('161 801 XOF');
        $this->get("/sales/quotes/{$quote->id}/print")->assertOk()
            ->assertSee('cent soixante et un mille huit cent un francs CFA')
            ->assertSee('Bon pour accord');
    }

    public function test_all_screens_render(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create(['name' => 'Client Écran']);
        $product = Product::factory()->create(['name' => 'Produit Écran']);

        $this->get('/sales/quotes/create?customer='.$customer->id)->assertOk()->assertSee('Nouveau devis')->assertSee('Produit Écran')->assertSee('data-line-template', false);
        $this->get('/sales/orders/create')->assertOk()->assertSee('Nouvelle commande')->assertSee('Livraison prévue le');
        $this->get('/customers/create')->assertOk();
        $this->get('/suppliers/create')->assertOk();

        $this->post('/sales/quotes', $this->quotePayload($customer, $product))->assertSessionHasNoErrors();
        $quote = Sale::firstOrFail();
        $this->get("/sales/quotes/{$quote->id}/edit")->assertOk()->assertSee('Produit Écran')->assertSee('value="15000"', false);
        $this->get('/sales/quotes')->assertOk()->assertSee('Client Écran');
        $this->get("/customers/{$customer->id}")->assertOk()->assertSee($quote->number);

        // Erreur de validation : le formulaire se réaffiche avec les lignes saisies
        $this->from('/sales/quotes/create')->post('/sales/quotes', ['customer_id' => $customer->id, 'issued_on' => '', 'lines' => [['description' => 'Gardé', 'quantity' => '2', 'unit_price' => '5']]])
            ->assertSessionHasErrors('issued_on');
        $this->get('/sales/quotes/create')->assertOk()->assertSee('value="Gardé"', false);
    }

    public function test_validation_errors(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();

        $this->post('/sales/quotes', ['customer_id' => $customer->id, 'issued_on' => '2026-12-10', 'lines' => [['description' => '', 'quantity' => '1']]])
            ->assertSessionHasErrors('lines');

        $this->post('/sales/quotes', ['customer_id' => $customer->id, 'issued_on' => '2026-12-10', 'lines' => [['description' => 'Article', 'quantity' => '0', 'unit_price' => '10']]])
            ->assertSessionHasErrors('lines.0.quantity');

        $this->post('/sales/quotes', ['customer_id' => $customer->id, 'issued_on' => '2026-12-10', 'due_on' => '2026-12-01', 'lines' => [['description' => 'A', 'quantity' => 1, 'unit_price' => 1]]])
            ->assertSessionHasErrors('due_on');

        $inactive = Customer::factory()->create(['is_active' => false]);
        $this->post('/sales/quotes', ['customer_id' => $inactive->id, 'issued_on' => '2026-12-10', 'lines' => [['description' => 'A', 'quantity' => 1, 'unit_price' => 1]]])
            ->assertSessionHasErrors('customer_id');

        $this->assertSame(0, Sale::count());
    }

    public function test_quote_lifecycle_and_conversion_to_order(): void
    {
        $this->actingAsMember(CompanyRole::Seller);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $this->post('/sales/quotes', $this->quotePayload($customer, $product));
        $quote = Sale::firstOrFail();

        $this->post("/sales/quotes/{$quote->id}/send")->assertSessionHasNoErrors();
        $this->assertSame(SaleStatus::Sent, $quote->fresh()->status);

        // Un devis envoyé reste modifiable
        $payload = $this->quotePayload($customer, $product);
        $payload['lines'] = [['product_id' => $product->id, 'quantity' => '2', 'unit_price' => '1000', 'tax_rate' => '0']];
        $this->put("/sales/quotes/{$quote->id}", $payload)->assertSessionHasNoErrors();
        $this->assertSame('2000.00', $quote->fresh()->total);
        $this->assertSame(1, $quote->lines()->count());

        $this->post("/sales/quotes/{$quote->id}/accept");
        $this->post("/sales/quotes/{$quote->id}/convert")->assertRedirect();

        $quote->refresh();
        $this->assertSame(SaleStatus::Converted, $quote->status);
        $order = $quote->order()->with('lines')->firstOrFail();
        $this->assertSame(SaleType::Order, $order->type);
        $this->assertSame(SaleStatus::Draft, $order->status);
        $this->assertStringStartsWith('CMD-', $order->number);
        $this->assertSame('2000.00', $order->total);
        $this->assertCount(1, $order->lines);

        // Un devis transformé n'est plus modifiable ni transformable
        $this->put("/sales/quotes/{$quote->id}", $payload)->assertSessionHas('error');
        $this->post("/sales/quotes/{$quote->id}/convert")->assertSessionHas('error');
        $this->assertSame(1, Sale::ofType(SaleType::Order)->count());
    }

    public function test_quote_and_order_urls_are_not_interchangeable(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $this->post('/sales/quotes', $this->quotePayload($customer, $product));
        $quote = Sale::firstOrFail();

        $this->get("/sales/orders/{$quote->id}")->assertNotFound();
        $this->post("/sales/orders/{$quote->id}/confirm")->assertNotFound();
    }

    public function test_viewer_can_read_but_not_write(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $this->post('/sales/quotes', $this->quotePayload($customer, $product));
        $quote = Sale::firstOrFail();

        $this->actingAsMember(CompanyRole::Viewer, $company);
        $this->get('/sales/quotes')->assertOk()->assertSee($quote->number);
        $this->get("/sales/quotes/{$quote->id}")->assertOk()->assertDontSee('Transformer en commande');
        $this->get('/sales/quotes/create')->assertForbidden();
        $this->post("/sales/quotes/{$quote->id}/convert")->assertForbidden();
        $this->post('/sales/quotes', $this->quotePayload($customer, $product))->assertForbidden();
    }

    public function test_numbering_restarts_each_year(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();

        $this->post('/sales/quotes', $this->quotePayload($customer, $product, ['issued_on' => '2026-12-31', 'due_on' => null]));
        $this->post('/sales/quotes', $this->quotePayload($customer, $product, ['issued_on' => '2026-12-31', 'due_on' => null]));
        $this->post('/sales/quotes', $this->quotePayload($customer, $product, ['issued_on' => '2027-01-02', 'due_on' => null]));

        $this->assertSame(['DEV-2026-00001', 'DEV-2026-00002', 'DEV-2027-00001'], Sale::orderBy('id')->pluck('number')->all());
    }
}
