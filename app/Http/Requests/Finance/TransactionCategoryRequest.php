<?php

namespace App\Http\Requests\Finance;

use App\Models\TransactionCategory;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', TransactionCategory::class);
    }

    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['in', 'out'])],
            'name' => ['required', 'string', 'max:255', Rule::unique('transaction_categories')
                ->where('company_id', app(CurrentCompany::class)->id())->where('direction', $this->input('direction'))],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'direction' => 'type'];
    }
}
