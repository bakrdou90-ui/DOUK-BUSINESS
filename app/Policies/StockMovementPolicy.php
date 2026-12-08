<?php

namespace App\Policies;

use App\Enums\Permission;

class StockMovementPolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::StockView;
    }

    protected function managePermission(): Permission
    {
        return Permission::StockManage;
    }
}
