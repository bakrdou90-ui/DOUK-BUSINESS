<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Crée le compte super administrateur s'il n'existe pas.
 * Ne modifie jamais un compte existant.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('douk.super_admin');

        if (empty($config['email'])) {
            $this->command?->warn('SUPER_ADMIN_EMAIL est vide dans .env : aucun super administrateur créé.');

            return;
        }

        $email = Str::lower($config['email']);

        if (User::withTrashed()->where('email', $email)->exists()) {
            $this->command?->info("Le compte {$email} existe déjà : il n'a pas été modifié.");

            return;
        }

        $password = $config['password'] ?: Str::password(16);

        $user = User::create([
            'name' => $config['name'],
            'email' => $email,
            'password' => $password,
            'locale' => 'fr',
        ]);

        $user->forceFill([
            'is_super_admin' => true,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ])->save();

        $this->command?->info("Super administrateur créé : {$email}");

        if (empty($config['password'])) {
            $this->command?->warn("Mot de passe généré (à changer) : {$password}");
        }
    }
}
