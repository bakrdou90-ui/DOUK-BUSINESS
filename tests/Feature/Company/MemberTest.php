<?php

namespace Tests\Feature\Company;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_adds_a_new_member_who_receives_a_password_link(): void
    {
        Notification::fake();
        [, $company] = $this->actingAsMember(CompanyRole::Owner);

        $this->post('/members', ['email' => 'Vendeur@Douk.test', 'name' => 'Awa Vendeuse', 'role' => 'seller'])
            ->assertRedirect('/members')
            ->assertSessionHasNoErrors();

        $member = User::where('email', 'vendeur@douk.test')->firstOrFail();
        $this->assertSame(CompanyRole::Seller, $member->roleIn($company));
        Notification::assertSentTo($member, ResetPassword::class);
    }

    public function test_existing_account_is_added_without_creating_a_new_one(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Admin);
        $existing = User::factory()->create(['email' => 'compta@douk.test']);

        $this->post('/members', ['email' => 'compta@douk.test', 'role' => 'accountant'])->assertSessionHasNoErrors();

        $this->assertSame(1, User::where('email', 'compta@douk.test')->count());
        $this->assertSame(CompanyRole::Accountant, $existing->roleIn($company));
    }

    public function test_name_is_required_for_a_new_account(): void
    {
        $this->actingAsMember(CompanyRole::Owner);

        $this->post('/members', ['email' => 'nouveau@douk.test', 'role' => 'seller'])->assertSessionHasErrors('name');
    }

    public function test_admin_cannot_appoint_an_owner(): void
    {
        $this->actingAsMember(CompanyRole::Admin);

        $this->post('/members', ['email' => 'x@douk.test', 'name' => 'X', 'role' => 'owner'])->assertSessionHasErrors('role');
    }

    public function test_seller_cannot_manage_members(): void
    {
        $this->actingAsMember(CompanyRole::Seller);

        $this->get('/members')->assertForbidden();
        $this->post('/members', ['email' => 'x@douk.test', 'name' => 'X', 'role' => 'seller'])->assertForbidden();
    }

    public function test_viewer_can_see_members_but_not_add(): void
    {
        $this->actingAsMember(CompanyRole::Viewer);

        $this->get('/members')->assertOk()->assertDontSee('Ajouter un membre');
        $this->get('/members/create')->assertForbidden();
    }

    public function test_last_owner_cannot_be_downgraded_or_removed(): void
    {
        [$owner, $company] = $this->actingAsMember(CompanyRole::Owner);
        $membership = CompanyMembership::where('user_id', $owner->id)->firstOrFail();

        $this->put("/members/{$membership->id}", ['role' => 'admin', 'is_active' => 1])->assertSessionHasErrors('role');
        $this->assertSame(CompanyRole::Owner, $owner->fresh()->roleIn($company));

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->delete("/members/{$membership->id}")->assertSessionHas('error');
        $this->assertNotNull($owner->fresh()->roleIn($company));
    }

    public function test_member_can_be_updated_and_removed_without_deleting_the_account(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $seller = User::factory()->create();
        $company->addMember($seller, CompanyRole::Seller);
        $membership = CompanyMembership::where('user_id', $seller->id)->firstOrFail();

        $this->put("/members/{$membership->id}", ['role' => 'storekeeper', 'is_active' => 1])->assertRedirect('/members');
        $this->assertSame(CompanyRole::Storekeeper, $seller->fresh()->roleIn($company));

        $this->delete("/members/{$membership->id}")->assertRedirect('/members');
        $this->assertNull($seller->fresh()->roleIn($company));
        $this->assertNotNull(User::find($seller->id));
        $this->assertNull($seller->fresh()->current_company_id);
    }

    public function test_deactivated_member_loses_access(): void
    {
        [, $company] = $this->actingAsMember(CompanyRole::Owner);
        $seller = User::factory()->create();
        $company->addMember($seller, CompanyRole::Seller);
        $membership = CompanyMembership::where('user_id', $seller->id)->firstOrFail();

        $this->put("/members/{$membership->id}", ['role' => 'seller', 'is_active' => 0]);

        $this->actingAs($seller->fresh())->get('/dashboard')->assertRedirect('/companies');
    }

    public function test_membership_of_another_company_is_not_reachable(): void
    {
        $this->actingAsMember(CompanyRole::Owner);
        $otherOwner = User::factory()->create();
        Company::factory()->withMember($otherOwner)->create();
        $foreign = CompanyMembership::where('user_id', $otherOwner->id)->firstOrFail();

        $this->get("/members/{$foreign->id}/edit")->assertNotFound();
        $this->delete("/members/{$foreign->id}")->assertNotFound();
    }
}
