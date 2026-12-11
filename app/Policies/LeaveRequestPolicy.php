<?php

namespace App\Policies;

use App\Enums\Permission;

class LeaveRequestPolicy extends CompanyResourcePolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::HrView;
    }

    protected function managePermission(): Permission
    {
        return Permission::HrManage;
    }
}
