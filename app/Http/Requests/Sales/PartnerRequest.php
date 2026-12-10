<?php

namespace App\Http\Requests\Sales;

use App\Enums\CustomerType;
use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Models\Customer;
use App\Models\Supplier;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Fiche client ou fournisseur (le modèle est déduit de la route : customer / supplier).
 */
class PartnerRequest extends FormRequest
{
    use NormalizesNumbers;

    public function isCustomer(): bool
    {
        return $this->routeIs('customers.*', 'api.v1.customers.*');
    }

    /** @return class-string<Customer|Supplier> */
    public function modelClass(): string
    {
        return $this->isCustomer() ? Customer::class : Supplier::class;
    }

    public function partner(): Customer|Supplier|null
    {
        return $this->route('customer') ?? $this->route('supplier');
    }

    public function authorize(): bool
    {
        $partner = $this->partner();

        return $partner ? $this->user()->can('update', $partner) : $this->user()->can('create', $this->modelClass());
    }

    public function rules(): array
    {
        $table = $this->isCustomer() ? 'customers' : 'suppliers';

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(CustomerType::class)],
            'code' => ['nullable', 'string', 'max:30', Rule::unique($table, 'code')->where('company_id', app(CurrentCompany::class)->id())->ignore($this->partner())],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'payment_terms' => ['nullable', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
            ...($this->isCustomer() ? ['credit_limit' => ['nullable', 'numeric', 'min:0', 'max:9999999999999']] : []),
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'code', 'contact_name' => 'contact', 'tax_id' => 'NINEA / NIF', 'payment_terms' => 'délai de paiement',
            'credit_limit' => 'plafond de crédit', 'city' => 'ville', 'address' => 'adresse',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['credit_limit', 'payment_terms']);

        $this->merge([
            'code' => $this->filled('code') ? strtoupper(trim((string) $this->code)) : null,
            'payment_terms' => $this->input('payment_terms') ?? 0,
            ...($this->isCustomer() ? ['credit_limit' => $this->input('credit_limit') ?? 0] : []),
        ]);
    }
}
