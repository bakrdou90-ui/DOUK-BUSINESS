<?php

namespace App\Http\Requests\HR;

use App\Http\Requests\Concerns\NormalizesNumbers;
use Illuminate\Foundation\Http\FormRequest;

class PayslipRequest extends FormRequest
{
    use NormalizesNumbers;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('payslip'));
    }

    public function rules(): array
    {
        $amount = ['nullable', 'numeric', 'min:0', 'max:9999999999'];

        return [
            'base_salary' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'overtime' => $amount, 'bonuses' => $amount, 'allowances' => $amount, 'advances' => $amount,
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['base_salary' => 'salaire de base', 'overtime' => 'heures supplémentaires', 'bonuses' => 'primes',
            'allowances' => 'indemnités', 'advances' => 'avances et retenues'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['base_salary', 'overtime', 'bonuses', 'allowances', 'advances']);
    }
}
