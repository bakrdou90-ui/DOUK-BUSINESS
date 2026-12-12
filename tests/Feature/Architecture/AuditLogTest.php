<?php

namespace Tests\Feature\Architecture;

use App\Enums\CompanyRole;
use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_changes_are_recorded_with_before_and_after_values(): void
    {
        [$user, $company] = $this->actingAsMember(CompanyRole::Owner);
        $product = Product::factory()->create(['company_id' => $company->id, 'name' => 'Ciment', 'sale_price' => 5000]);

        $this->put("/products/{$product->id}", [
            'name' => 'Ciment', 'type' => 'product', 'unit' => 'sac', 'sale_price' => '5500', 'track_stock' => 1, 'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $log = ActivityLog::where('event', 'updated')->where('subject_id', $product->id)->latest('id')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($company->id, $log->company_id);
        $this->assertSame('Ciment', $log->subject_label);
        $this->assertEquals(5000, $log->changes['sale_price']['old']);
        $this->assertEquals(5500, $log->changes['sale_price']['new']);

        $this->get('/audit')->assertOk()->assertSee('Ciment')->assertSee('Prix de vente')->assertSee('5 500');
    }

    public function test_audit_page_renders_structured_values(): void
    {
        [$user, $company] = $this->actingAsMember(CompanyRole::Owner);
        // Ancienne entrée (avant correctif) : détail de bulletin journalisé sous forme de tableau
        ActivityLog::forceCreate([
            'company_id' => $company->id, 'user_id' => $user->id, 'event' => 'updated',
            'subject_type' => 'App\\Models\\Payslip', 'subject_id' => 1, 'subject_label' => 'BP-0001',
            'changes' => ['details' => ['old' => [['name' => 'IPRES']], 'new' => [['name' => 'IPRES'], ['name' => 'CSS']]]],
        ]);

        $this->get('/audit')->assertOk()->assertSee('BP-0001')->assertSee('2 lignes');
    }

    public function test_role_changes_are_audited_and_secrets_are_never_logged(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $this->post('/members', ['email' => 'awa@douk.test', 'name' => 'Awa', 'role' => 'seller']);

        $this->assertTrue(ActivityLog::where('subject_label', 'Awa')->where('event', 'created')->exists());
        $this->assertSame('Vendeur', ActivityLog::displayValue('role', 'seller'));
        $this->assertFalse(ActivityLog::all()->contains(fn ($log) => array_key_exists('password', $log->changes ?? [])));
    }

    public function test_audit_log_is_immutable_and_restricted(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        Product::factory()->create(['company_id' => $company->id]);
        $log = ActivityLog::firstOrFail();

        try {
            $log->update(['event' => 'falsifié']);
            $this->fail('Le journal ne doit pas être modifiable.');
        } catch (\LogicException) {
            $this->assertSame('created', $log->fresh()->event);
        }

        $this->actingAsMember(CompanyRole::Seller);
        $this->get('/audit')->assertForbidden();
    }

    public function test_audit_entries_are_isolated_per_company(): void
    {
        [, $first] = $this->actingAsMember(CompanyRole::Owner);
        Product::factory()->create(['company_id' => $first->id, 'name' => 'Produit de la première']);

        $this->actingAsMember(CompanyRole::Owner);
        $this->get('/audit')->assertOk()->assertDontSee('Produit de la première');
    }
}
