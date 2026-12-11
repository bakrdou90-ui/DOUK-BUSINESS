<?php

namespace App\Http\Requests\HR;

use App\Enums\ContractType;
use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    use NormalizesNumbers;

    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee ? $this->user()->can('update', $employee) : $this->user()->can('create', Employee::class);
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'contract_type' => ['required', Rule::enum(ContractType::class)],
            'hired_on' => ['nullable', 'date'],
            'left_on' => ['nullable', 'date', 'after_or_equal:hired_on'],
            'base_salary' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'leave_days_per_month' => ['required', 'numeric', 'min:0', 'max:5'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'id_number' => ['nullable', 'string', 'max:50'],
            'social_security_number' => ['nullable', 'string', 'max:50'],
            'bank_account' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['first_name' => 'prénom', 'last_name' => 'nom', 'job_title' => 'poste', 'department' => 'service', 'contract_type' => 'contrat',
            'hired_on' => 'date d\'embauche', 'left_on' => 'date de sortie', 'base_salary' => 'salaire de base',
            'leave_days_per_month' => 'congés acquis par mois', 'birth_date' => 'date de naissance'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['base_salary', 'leave_days_per_month']);
        $this->merge(['is_active' => $this->has('is_active') ? $this->boolean('is_active') : true]);
    }
}
