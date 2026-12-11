<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Models\ExchangeRate;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExchangeRateRequest extends FormRequest
{
    use NormalizesNumbers;

    public function authorize(): bool
    {
        return $this->user()->can('create', ExchangeRate::class);
    }

    public function rules(): array
    {
        $company = app(CurrentCompany::class)->get();

        return [
            'currency' => ['required', 'string', 'size:3', 'alpha', Rule::notIn([$company->currency])],
            'rate' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'valid_on' => ['required', 'date'],
        ];
    }

    public function attributes(): array
    {
        return ['currency' => 'devise', 'rate' => 'taux', 'valid_on' => 'date'];
    }

    public function messages(): array
    {
        return ['currency.not_in' => 'C\'est déjà la monnaie de l\'entreprise.'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['rate']);
        $this->merge(['currency' => strtoupper(trim((string) $this->input('currency')))]);
    }
}
