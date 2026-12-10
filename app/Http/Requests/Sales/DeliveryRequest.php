<?php

namespace App\Http\Requests\Sales;

use App\Models\Delivery;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('sale')) && $this->user()->can('create', Delivery::class);
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('company_id', app(CurrentCompany::class)->id())],
            'delivered_on' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
            'carrier' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return ['warehouse_id' => 'dépôt', 'delivered_on' => 'date de livraison', 'carrier' => 'livreur', 'quantities.*' => 'quantité'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'quantities' => collect($this->input('quantities', []))
                ->map(fn ($q) => $q === null || $q === '' ? null : str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim((string) $q)))
                ->all(),
        ]);
    }
}
