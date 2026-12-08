<?php

namespace App\Policies;

use App\Enums\Permission;

class CompanyMembershipPolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::MembersView;
    }

    protected function managePermission(): Permission
    {
        return Permission::MembersManage;
    }
}
