<?php

namespace App\Http\Requests\Company;

use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');

        return $company ? $this->user()->can('update', $company) : $this->user()->can('create', Company::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'registration_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'size:2'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('douk.currencies')))],
            'timezone' => ['required', Rule::in(array_keys(config('douk.timezones')))],
            'is_active' => ['sometimes', 'boolean'],
            'owner_email' => ['nullable', 'email', Rule::exists('users', 'email')],
        ];
    }

    public function attributes(): array
    {
        return [
            'legal_name' => 'raison sociale',
            'tax_id' => 'numéro fiscal',
            'registration_number' => 'registre du commerce',
            'address' => 'adresse',
            'city' => 'ville',
            'country' => 'pays',
            'currency' => 'devise',
            'timezone' => 'fuseau horaire',
            'owner_email' => 'e-mail du propriétaire',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'country' => $this->country ? strtoupper($this->country) : null,
            'currency' => strtoupper((string) $this->currency),
            'timezone' => $this->timezone ?: config('douk.default_timezone'),
            'owner_email' => $this->owner_email ? strtolower($this->owner_email) : null,
        ]);
    }
}
