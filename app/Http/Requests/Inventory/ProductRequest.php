<?php

namespace App\Http\Requests\Inventory;

use App\Enums\ProductType;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('products.manage');
    }

    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ProductType::class)],
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('products', 'sku')->where('company_id', $companyId)->ignore($product)],
            'barcode' => ['nullable', 'string', 'max:64'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('company_id', $companyId)],
            'unit' => ['required', 'string', 'max:20'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'sale_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'track_stock' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:5000'],
            'initial_stock' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'sku' => 'référence', 'barcode' => 'code-barres', 'category_id' => 'catégorie', 'unit' => 'unité',
            'purchase_price' => 'prix d\'achat', 'sale_price' => 'prix de vente', 'tax_rate' => 'taux de TVA',
            'min_stock' => 'seuil d\'alerte', 'initial_stock' => 'stock initial', 'type' => 'type',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Accepte la virgule comme séparateur décimal (12,5 → 12.5).
        $numeric = ['purchase_price', 'sale_price', 'tax_rate', 'min_stock', 'initial_stock'];
        $data = [];
        foreach ($numeric as $field) {
            if ($this->filled($field)) {
                $data[$field] = str_replace([' ', ','], ['', '.'], (string) $this->input($field));
            }
        }
        $data['sku'] = $this->filled('sku') ? strtoupper(trim($this->sku)) : null;
        $data['tax_rate'] = $data['tax_rate'] ?? 0;
        $data['min_stock'] = $data['min_stock'] ?? 0;
        $data['purchase_price'] = $data['purchase_price'] ?? 0;
        $this->merge($data);
    }
}
