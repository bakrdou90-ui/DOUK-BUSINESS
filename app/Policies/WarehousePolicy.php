<?php

namespace App\Policies;

use App\Enums\Permission;

class WarehousePolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::StockView;
    }

    protected function managePermission(): Permission
    {
        return Permission::WarehousesManage;
    }
}
