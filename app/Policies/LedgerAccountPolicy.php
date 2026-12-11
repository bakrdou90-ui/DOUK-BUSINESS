<?php

namespace App\Policies;

use App\Enums\Permission;

class LedgerAccountPolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::AccountingView;
    }

    protected function managePermission(): Permission
    {
        return Permission::AccountingManage;
    }
}
