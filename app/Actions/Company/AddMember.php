<?php

namespace App\Actions\Company;

use App\Enums\CompanyRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AddMember
{
    /**
     * Ajoute un compte existant ou crée le compte (la personne reçoit un lien pour choisir son mot de passe).
     *
     * @return array{user: User, created: bool}
     */
    public function handle(Company $company, string $email, ?string $name, CompanyRole $role): array
    {
        $email = Str::lower(trim($email));
        $user = User::where('email', $email)->first();

        if ($user && $company->users()->whereKey($user->id)->exists()) {
            throw new BusinessRuleException('Cet utilisateur est déjà membre de l\'entreprise.', 'email');
        }

        $created = false;

        DB::transaction(function () use (&$user, &$created, $company, $email, $name, $role) {
            if (! $user) {
                $user = User::create(['name' => $name, 'email' => $email, 'password' => Str::password(32), 'locale' => 'fr']);
                $created = true;
            }
            $company->addMember($user, $role);
        });

        if ($created) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return ['user' => $user, 'created' => $created];
    }
}
