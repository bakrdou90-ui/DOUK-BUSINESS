<?php

namespace App\Policies;

use App\Enums\Permission;

class CategoryPolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::ProductsView;
    }

    protected function managePermission(): Permission
    {
        return Permission::ProductsManage;
    }
}
