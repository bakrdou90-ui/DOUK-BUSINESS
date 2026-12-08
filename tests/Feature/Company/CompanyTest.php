<?php

namespace Tests\Feature\Company;

use App\Enums\CompanyRole;
use App\Enums\Permission;
use App\Models\Company;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_company_is_redirected_to_company_list(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertRedirect('/companies')
            ->assertSessionHas('error');
    }

    public function test_super_admin_creates_a_company_with_an_owner_and_default_warehouse(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $owner = User::factory()->create(['email' => 'patron@douk.test']);

        $this->actingAs($admin)->post('/companies', [
            'name' => 'Douk Distribution',
            'currency' => 'xof',
            'country' => 'sn',
            'owner_email' => 'Patron@Douk.test',
            'is_active' => 1,
        ])->assertRedirect('/companies')->assertSessionHasNoErrors();

        $company = Company::where('name', 'Douk Distribution')->firstOrFail();
        $this->assertSame('douk-distribution', $company->slug);
        $this->assertSame('SN', $company->country);
        $this->assertSame(CompanyRole::Owner, $owner->fresh()->roleIn($company));
        $this->assertSame($company->id, $owner->fresh()->current_company_id);
        $this->assertTrue(Warehouse::where('company_id', $company->id)->where('is_default', true)->exists());
    }

    public function test_regular_user_cannot_create_a_company(): void
    {
        $this->actingAsMember(CompanyRole::Owner);

        $this->get('/companies/create')->assertForbidden();
        $this->post('/companies', ['name' => 'Pirate', 'currency' => 'XOF'])->assertForbidden();
    }

    public function test_owner_can_update_company_but_not_deactivate_it(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);

        $this->put("/companies/{$company->id}", [
            'name' => 'Nouveau nom',
            'currency' => 'EUR',
            'is_active' => 0,
        ])->assertRedirect('/companies');

        $company->refresh();
        $this->assertSame('Nouveau nom', $company->name);
        $this->assertSame('EUR', $company->currency);
        $this->assertTrue($company->is_active);
    }

    public function test_seller_cannot_update_company(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Seller);

        $this->get("/companies/{$company->id}/edit")->assertForbidden();
    }

    public function test_user_only_sees_and_switches_to_own_companies(): void
    {
        [$user, $mine] = $this->actingAsMember(CompanyRole::Manager);
        $second = Company::factory()->withMember($user, CompanyRole::Viewer)->create(['name' => 'Ma deuxième']);
        $foreign = Company::factory()->create(['name' => 'Société étrangère']);

        $this->get('/companies')->assertOk()->assertSee($mine->name)->assertSee('Ma deuxième')->assertDontSee('Société étrangère');

        $this->post("/companies/{$second->id}/switch")->assertRedirect('/dashboard');
        $this->assertSame($second->id, $user->fresh()->current_company_id);

        $this->post("/companies/{$foreign->id}/switch")->assertForbidden();
    }

    public function test_inactive_company_is_not_accessible(): void
    {
        [$user, $company] = $this->actingAsMember(CompanyRole::Owner);
        $company->update(['is_active' => false]);

        $this->get('/dashboard')->assertRedirect('/companies');
        $this->assertFalse($user->fresh()->canAccessCompany($company->fresh()));
    }

    public function test_super_admin_can_access_any_company(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $company = Company::factory()->create();

        $this->actingAs($admin)->post("/companies/{$company->id}/switch")->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee($company->name);
    }

    public function test_role_permissions_matrix(): void
    {
        $this->assertTrue(CompanyRole::Owner->can(Permission::MembersManage));
        $this->assertFalse(CompanyRole::Manager->can(Permission::MembersManage));
        $this->assertTrue(CompanyRole::Storekeeper->can(Permission::StockManage));
        $this->assertFalse(CompanyRole::Seller->can(Permission::StockManage));
        $this->assertFalse(CompanyRole::Viewer->can(Permission::ProductsManage));
        $this->assertTrue(CompanyRole::Viewer->can(Permission::ProductsView));
    }
}
