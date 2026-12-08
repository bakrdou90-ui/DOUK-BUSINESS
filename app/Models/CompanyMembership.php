<?php

namespace App\Models;

use App\Enums\CompanyRole;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CompanyMembership extends Pivot
{
    use RecordsActivity;

    protected $table = 'company_user';

    public $incrementing = true;

    public function auditLabel(): string
    {
        return (string) User::whereKey($this->user_id)->value('name');
    }

    protected function casts(): array
    {
        return [
            'role' => CompanyRole::class,
            'is_active' => 'boolean',
        ];
    }
}
