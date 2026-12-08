<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Company;
use App\Models\User;

/**
 * Le super administrateur a tous les droits (Gate::before).
 * Création et désactivation des entreprises : super administrateur uniquement.
 */
class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Company $company): bool
    {
        return $user->canAccessCompany($company);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Company $company): bool
    {
        return $user->hasPermission(Permission::CompanyUpdate, $company);
    }

    public function delete(User $user, Company $company): bool
    {
        return false;
    }
}
