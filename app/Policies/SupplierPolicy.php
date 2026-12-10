<?php

namespace App\Policies;

use App\Enums\Permission;

class SupplierPolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::PurchasesView;
    }

    protected function managePermission(): Permission
    {
        return Permission::PurchasesManage;
    }
}
