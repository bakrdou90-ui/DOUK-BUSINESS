<?php

namespace App\Policies;

use App\Enums\Permission;

class ExchangeRatePolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::FinanceView;
    }

    protected function managePermission(): Permission
    {
        return Permission::FinanceManage;
    }
}
