<?php

namespace Tests\Feature\Account;

use App\Enums\CompanyRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_and_update(): void
    {
        [$user] = $this->actingAsMember(CompanyRole::Seller);

        $this->get('/profile')->assertOk()->assertSee('Mon profil')->assertSee('Vendeur');

        $this->put('/profile', ['name' => 'Awa Diop', 'email' => 'AWA@douk.test', 'phone' => '+221 77 000 00 00'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Awa Diop', $user->name);
        $this->assertSame('awa@douk.test', $user->email);
    }

    public function test_user_cannot_change_email_to_an_existing_one(): void
    {
        User::factory()->create(['email' => 'pris@douk.test']);
        $this->actingAsMember();

        $this->put('/profile', ['name' => 'X', 'email' => 'pris@douk.test'])->assertSessionHasErrors('email');
    }

    public function test_password_change_requires_current_password_and_revokes_devices(): void
    {
        [$user] = $this->actingAsMember();
        $user->createToken('telephone');

        $this->put('/profile/password', ['current_password' => 'mauvais', 'password' => 'NouveauPass1', 'password_confirmation' => 'NouveauPass1'])
            ->assertSessionHasErrors('current_password');

        $this->put('/profile/password', ['current_password' => 'password', 'password' => 'NouveauPass1', 'password_confirmation' => 'NouveauPass1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NouveauPass1', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_user_can_only_revoke_own_devices(): void
    {
        [$user] = $this->actingAsMember();
        $mine = $user->createToken('mon-telephone')->accessToken;
        $other = User::factory()->create()->createToken('autre')->accessToken;

        $this->get('/profile')->assertSee('mon-telephone');
        $this->delete("/profile/tokens/{$other->id}")->assertNotFound();
        $this->delete("/profile/tokens/{$mine->id}")->assertSessionHas('status');

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $mine->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $other->id]);
    }

    public function test_profile_is_available_without_a_company(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk();
    }
}
