<?php

namespace App\Http\Requests\Invoicing;

use App\Enums\InvoiceKind;
use App\Http\Requests\Concerns\ValidatesDocumentLines;
use App\Models\Invoice;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Facture client (route invoices.*) ou fournisseur (route supplier-invoices.*), brouillon uniquement.
 */
class InvoiceRequest extends FormRequest
{
    use ValidatesDocumentLines;

    public function kind(): InvoiceKind
    {
        return $this->routeIs('supplier-invoices.*', 'api.v1.supplier-invoices.*') ? InvoiceKind::Supplier : InvoiceKind::Customer;
    }

    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice ? $this->user()->can('update', $invoice) : $this->user()->can('create', [Invoice::class, $this->kind()]);
    }

    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();
        $partner = $this->kind()->isPurchase()
            ? ['supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('company_id', $companyId)->whereNull('deleted_at')]]
            : ['customer_id' => ['required', Rule::exists('customers', 'id')->where('company_id', $companyId)->whereNull('deleted_at')],
                'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('company_id', $companyId)]];

        return [
            ...$partner,
            'issued_on' => ['required', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:issued_on'],
            'reference' => [$this->kind()->isPurchase() ? 'required' : 'nullable', 'string', 'max:100'],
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
            'customer_id' => 'client', 'supplier_id' => 'fournisseur', 'warehouse_id' => 'dépôt', 'issued_on' => 'date',
            'due_on' => 'échéance', 'reference' => $this->kind()->isPurchase() ? 'n° de facture du fournisseur' : 'référence',
            ...$this->lineAttributes(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->prepareLines();
    }
}
