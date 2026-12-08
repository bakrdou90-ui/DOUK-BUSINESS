<?php

namespace App\Policies;

use App\Models\User;

/**
 * Gestion globale des comptes : super administrateur uniquement (Gate::before).
 * Les membres d'une entreprise sont gérés via la permission « members.manage ».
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
        return false;
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
