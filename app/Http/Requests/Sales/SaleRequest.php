<?php

namespace App\Http\Requests\Sales;

use App\Http\Requests\Concerns\ValidatesDocumentLines;
use App\Models\Sale;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Devis ou commande avec ses lignes. Les lignes vides (sans produit ni désignation) sont ignorées.
 */
class SaleRequest extends FormRequest
{
    use ValidatesDocumentLines;

    public function authorize(): bool
    {
        $sale = $this->route('sale');

        return $sale ? $this->user()->can('update', $sale) : $this->user()->can('create', Sale::class);
    }

    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('company_id', $companyId)->whereNull('deleted_at')],
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('company_id', $companyId)],
            'issued_on' => ['required', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:issued_on'],
            'customer_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            ...$this->lineRules($companyId),
        ];
    }

    public function messages(): array
    {
        return $this->lineMessages();
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'client', 'warehouse_id' => 'dépôt', 'issued_on' => 'date', 'due_on' => 'échéance',
            'customer_reference' => 'référence client', ...$this->lineAttributes(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->prepareLines();
    }
}
