<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Journal d'audit : lecture seule. */
class ActivityLogPolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::AuditView;
    }

    protected function managePermission(): Permission
    {
        return Permission::AuditView;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }
}
