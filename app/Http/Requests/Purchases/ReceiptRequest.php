<?php

namespace App\Http\Requests\Purchases;

use App\Models\Receipt;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('purchaseOrder')) && $this->user()->can('create', Receipt::class);
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('company_id', app(CurrentCompany::class)->id())],
            'received_on' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
            'delivery_note' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return ['warehouse_id' => 'dépôt', 'received_on' => 'date de réception', 'delivery_note' => 'bon du fournisseur', 'quantities.*' => 'quantité'];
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
