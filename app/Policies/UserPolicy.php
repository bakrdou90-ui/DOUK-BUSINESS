<?php

namespace App\Policies;

use App\Models\User;

/**
 * Règles d'accès aux utilisateurs. Les super administrateurs ont tous les droits
 * (voir Gate::before dans AppServiceProvider). Les rôles par entreprise arrivent en phase 2.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, User $model): bool
    {
        return $user->is($model);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, User $model): bool
    {
        return $user->is($model);
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
