<?php

namespace App\Http\Requests\Inventory;

use App\Enums\StockMovementType;
use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Models\StockMovement;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockMovementRequest extends FormRequest
{
    use NormalizesNumbers;

    public function authorize(): bool
    {
        return $this->user()->can('create', StockMovement::class);
    }

    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'product_id' => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)->whereNull('deleted_at')],
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('company_id', $companyId)->where('is_active', true)],
            'type' => ['required', Rule::enum(StockMovementType::class)->only(StockMovementType::manual())],
            'quantity' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['product_id' => 'produit', 'warehouse_id' => 'dépôt', 'quantity' => 'quantité', 'unit_cost' => 'coût unitaire', 'reference' => 'référence'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['quantity', 'unit_cost']);
    }
}
