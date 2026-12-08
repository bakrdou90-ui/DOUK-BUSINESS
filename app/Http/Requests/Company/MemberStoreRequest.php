<?php

namespace App\Http\Requests\Company;

use App\Enums\CompanyRole;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MemberStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', CompanyMembership::class);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:150'],
            'role' => ['required', Rule::enum(CompanyRole::class)->only($this->assignableRoles())],
        ];
    }

    /**
     * Le nom n'est obligatoire que si aucun compte n'existe pour cet e-mail.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->filled('name') && ! User::where('email', $this->email)->exists()) {
                    $validator->errors()->add('name', 'Le nom est obligatoire pour créer un nouveau compte.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['role' => 'rôle'];
    }

    /** @return list<CompanyRole> */
    public function assignableRoles(): array
    {
        $company = app(CurrentCompany::class)->get();

        return CompanyRole::assignableBy($this->user()->roleIn($company), $this->user()->isSuperAdmin());
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->email))]);
    }
}
