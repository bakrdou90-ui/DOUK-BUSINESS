<?php

namespace App\Http\Requests\HR;

use App\Models\Payslip;
use Illuminate\Foundation\Http\FormRequest;

class PayrollPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Payslip::class);
    }

    public function rules(): array
    {
        return ['period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']];
    }

    public function messages(): array
    {
        return ['period.regex' => 'Choisissez un mois (AAAA-MM).'];
    }
}
