<?php

namespace App\Policies;

use App\Enums\Permission;

class DeliveryPolicy extends CompanyResourcePolicy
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
