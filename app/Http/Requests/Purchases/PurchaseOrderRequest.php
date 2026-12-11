<?php

namespace App\Http\Requests\Purchases;

use App\Http\Requests\Concerns\ValidatesDocumentLines;
use App\Models\PurchaseOrder;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseOrderRequest extends FormRequest
{
    use ValidatesDocumentLines;

    public function authorize(): bool
    {
        $order = $this->route('purchaseOrder');

        return $order ? $this->user()->can('update', $order) : $this->user()->can('create', PurchaseOrder::class);
    }

    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('company_id', $companyId)->whereNull('deleted_at')],
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('company_id', $companyId)],
            'ordered_on' => ['required', 'date'],
            'expected_on' => ['nullable', 'date', 'after_or_equal:ordered_on'],
            'supplier_reference' => ['nullable', 'string', 'max:100'],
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
            'supplier_id' => 'fournisseur', 'warehouse_id' => 'dépôt', 'ordered_on' => 'date', 'expected_on' => 'date de livraison prévue',
            'supplier_reference' => 'référence fournisseur', ...$this->lineAttributes(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->prepareLines();
    }
}
