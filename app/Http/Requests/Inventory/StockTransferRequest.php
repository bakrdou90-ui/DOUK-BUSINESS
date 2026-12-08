<?php

namespace App\Http\Requests\Inventory;

use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Models\StockMovement;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockTransferRequest extends FormRequest
{
    use NormalizesNumbers;

    public function authorize(): bool
    {
        return $this->user()->can('create', StockMovement::class);
    }

    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();
        $warehouse = Rule::exists('warehouses', 'id')->where('company_id', $companyId)->where('is_active', true);

        return [
            'product_id' => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)->whereNull('deleted_at')],
            'from_warehouse_id' => ['required', $warehouse],
            'to_warehouse_id' => ['required', 'different:from_warehouse_id', $warehouse],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['product_id' => 'produit', 'from_warehouse_id' => 'dépôt de départ', 'to_warehouse_id' => 'dépôt d\'arrivée', 'quantity' => 'quantité'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['quantity']);
    }
}
