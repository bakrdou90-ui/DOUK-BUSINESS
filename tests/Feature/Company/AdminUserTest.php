<?php

namespace Tests\Feature\Company;

use App\Enums\CompanyRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_manages_users(): void
    {
        $this->actingAsMember(CompanyRole::Owner);

        $this->get('/admin/users')->assertForbidden();
    }

    public function test_super_admin_creates_and_suspends_a_user(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        $this->post('/admin/users', [
            'name' => 'Moussa', 'email' => 'Moussa@Douk.test', 'locale' => 'fr', 'status' => 'active',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertRedirect('/admin/users')->assertSessionHasNoErrors();

        $user = User::where('email', 'moussa@douk.test')->firstOrFail();
        $user->createToken('mobile');

        $this->put("/admin/users/{$user->id}", [
            'name' => 'Moussa', 'email' => 'moussa@douk.test', 'locale' => 'fr', 'status' => 'suspended',
        ])->assertRedirect('/admin/users');

        $this->assertSame(UserStatus::Suspended, $user->fresh()->status);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_super_admin_cannot_suspend_himself(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'locale' => 'fr', 'status' => 'suspended', 'is_super_admin' => 1,
        ])->assertSessionHasErrors('status');

        $this->assertTrue($admin->fresh()->isActive());
    }
}
