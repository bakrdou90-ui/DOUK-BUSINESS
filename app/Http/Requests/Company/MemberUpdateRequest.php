<?php

namespace App\Http\Requests\Company;

use App\Enums\CompanyRole;
use Illuminate\Validation\Rule;

class MemberUpdateRequest extends MemberStoreRequest
{
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(CompanyRole::class)->only($this->assignableRoles())],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [];
    }
}
