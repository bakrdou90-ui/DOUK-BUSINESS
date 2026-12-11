<?php

namespace Tests\Feature\Api;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\TreasuryAccount;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessApiTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private function client(CompanyRole $role = CompanyRole::Owner): self
    {
        $user = User::factory()->create();
        $this->company ??= Company::factory()->create();
        $this->company->addMember($user, $role);
        $this->useCompany($this->company);
        $this->app['auth']->forgetGuards(); // chaque client mobile se réauthentifie avec son propre jeton

        return $this->withToken($user->createToken('android')->plainTextToken)->withHeader('X-Company-Id', (string) $this->company->id);
    }

    public function test_field_sales_flow_from_order_to_payment(): void
    {
        $api = $this->client();
        $customer = Customer::factory()->create(['name' => 'Kiosque Médina']);
        $product = Product::factory()->create(['name' => 'Savon', 'sale_price' => 500, 'tax_rate' => 18]);
        $warehouse = Warehouse::firstOrFail();

        // Stock : entrée depuis le mobile, puis sortie impossible au-delà du stock
        $api->postJson('/api/v1/stock-movements', ['product_id' => $product->id, 'warehouse_id' => $warehouse->id, 'type' => 'in', 'quantity' => '50', 'unit_cost' => '300'])
            ->assertCreated()->assertJsonPath('data.quantity', 50);
        $api->postJson('/api/v1/stock-movements', ['product_id' => $product->id, 'warehouse_id' => $warehouse->id, 'type' => 'out', 'quantity' => '80'])
            ->assertUnprocessable();
        $api->getJson('/api/v1/stock-movements?product_id='.$product->id)->assertOk()->assertJsonCount(1, 'data');
        $api->getJson('/api/v1/warehouses')->assertOk()->assertJsonPath('data.0.id', $warehouse->id);

        // Commande saisie par le vendeur
        $api->postJson('/api/v1/sales', ['type' => 'order', 'customer_id' => $customer->id, 'issued_on' => '2026-12-10',
            'lines' => [['product_id' => $product->id, 'description' => 'Savon', 'quantity' => 10, 'unit_price' => 500, 'tax_rate' => 18]]])
            ->assertCreated()->assertJsonPath('data.type', 'order')->assertJsonPath('data.total', 5900)->assertJsonPath('data.status', 'draft');
        $api->postJson('/api/v1/sales', ['customer_id' => $customer->id, 'issued_on' => '2026-12-10', 'lines' => []])->assertUnprocessable();
        $sale = $customer->sales()->firstOrFail();

        $api->postJson("/api/v1/sales/{$sale->id}/confirm")->assertOk()->assertJsonPath('data.status', 'confirmed');
        $api->postJson("/api/v1/sales/{$sale->id}/invoice")->assertCreated()->assertJsonPath('data.status', 'draft');
        $invoice = Invoice::firstOrFail();
        $api->postJson("/api/v1/invoices/{$invoice->id}/issue")->assertOk()->assertJsonPath('data.number', 'FAC-2026-00001')->assertJsonPath('data.balance', 5900);
        $api->postJson("/api/v1/invoices/{$invoice->id}/issue")->assertUnprocessable();
        $api->getJson('/api/v1/invoices?status=open')->assertOk()->assertJsonPath('data.0.number', 'FAC-2026-00001');

        // Encaissement sur place
        $cash = TreasuryAccount::firstOrFail();
        $api->getJson('/api/v1/treasury-accounts')->assertOk()->assertJsonPath('data.0.balance', 0);
        $api->postJson('/api/v1/payments', ['kind' => 'customer_payment', 'customer_id' => $customer->id, 'treasury_account_id' => $cash->id,
            'paid_on' => '2026-12-10', 'amount' => 5900, 'method' => 'cash'])
            ->assertCreated()->assertJsonPath('data.number', 'ENC-2026-00001')->assertJsonPath('data.allocations.0.invoice_number', 'FAC-2026-00001')
            ->assertJsonPath('data.counterparty', 'Kiosque Médina');
        $api->getJson("/api/v1/invoices/{$invoice->id}")->assertOk()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.lines.0.description', 'Savon');
        $api->getJson('/api/v1/payments')->assertOk()->assertJsonCount(1, 'data');
        $api->getJson('/api/v1/transaction-categories')->assertOk();

        $api->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.treasury.balance', 5900)
            ->assertJsonPath('data.sales.receivables', 0)
            ->assertJsonCount(12, 'data.sales.revenue_12_months');
    }

    public function test_api_permissions_and_isolation(): void
    {
        $owner = $this->client();
        $customer = Customer::factory()->create();
        $other = Company::factory()->create();
        $this->useCompany($other);
        $foreignCustomer = Customer::factory()->create();
        $this->useCompany($this->company);

        $seller = $this->client(CompanyRole::Seller);
        $seller->getJson('/api/v1/payments')->assertForbidden();
        $seller->postJson('/api/v1/stock-movements', [])->assertForbidden();
        $seller->getJson('/api/v1/dashboard')->assertOk()->assertJsonMissingPath('data.treasury');
        $seller->postJson('/api/v1/sales', ['customer_id' => $foreignCustomer->id, 'issued_on' => '2026-12-10',
            'lines' => [['description' => 'X', 'quantity' => 1, 'unit_price' => 1]]])->assertUnprocessable()->assertJsonValidationErrors('customer_id');

        $viewer = $this->client(CompanyRole::Viewer);
        $viewer->postJson('/api/v1/sales', ['customer_id' => $customer->id])->assertForbidden();
        $viewer->getJson('/api/v1/invoices')->assertOk();
    }

    public function test_installable_web_app_files(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('DOUK BUSINESS', $manifest['name']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));

        $this->get('/login')->assertOk()->assertSee('manifest.webmanifest');
    }
}
