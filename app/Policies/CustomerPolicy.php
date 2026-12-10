<?php

namespace App\Policies;

use App\Enums\Permission;

class CustomerPolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::SalesView;
    }

    protected function managePermission(): Permission
    {
        return Permission::SalesManage;
    }
}
