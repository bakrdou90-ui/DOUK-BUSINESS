<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_is_created(): void
    {
        config(['douk.super_admin' => ['name' => 'Admin', 'email' => 'Admin@Douk.test', 'password' => 'Secret123']]);

        $this->seed(SuperAdminSeeder::class);

        $user = User::where('email', 'admin@douk.test')->firstOrFail();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue(Hash::check('Secret123', $user->password));
    }

    public function test_existing_user_is_never_modified(): void
    {
        $existing = User::factory()->create(['email' => 'admin@douk.test']);
        $hash = $existing->password;
        config(['douk.super_admin' => ['name' => 'Admin', 'email' => 'admin@douk.test', 'password' => 'Autre123']]);

        $this->seed(SuperAdminSeeder::class);

        $this->assertSame($hash, $existing->fresh()->password);
        $this->assertFalse($existing->fresh()->isSuperAdmin());
    }
}
