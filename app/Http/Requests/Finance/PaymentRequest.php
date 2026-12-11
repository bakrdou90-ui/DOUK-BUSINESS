<?php

namespace App\Http\Requests\Finance;

use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Models\Payment;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    use NormalizesNumbers;

    public function authorize(): bool
    {
        return $this->user()->can('create', Payment::class);
    }

    public function kind(): PaymentKind
    {
        return PaymentKind::from($this->validated('kind'));
    }

    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();
        $kind = PaymentKind::tryFrom((string) $this->input('kind'));

        return [
            'kind' => ['required', Rule::in(array_map(fn ($k) => $k->value, PaymentKind::entry()))],
            'treasury_account_id' => ['required', Rule::exists('treasury_accounts', 'id')->where('company_id', $companyId)],
            'paid_on' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'customer_id' => [Rule::requiredIf($kind === PaymentKind::CustomerPayment), 'nullable',
                Rule::exists('customers', 'id')->where('company_id', $companyId)],
            'supplier_id' => [Rule::requiredIf($kind === PaymentKind::SupplierPayment), 'nullable',
                Rule::exists('suppliers', 'id')->where('company_id', $companyId)],
            'transaction_category_id' => [Rule::requiredIf(in_array($kind, [PaymentKind::Income, PaymentKind::Expense], true)), 'nullable',
                Rule::exists('transaction_categories', 'id')->where('company_id', $companyId)],
            'payee' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'allocations' => ['nullable', 'array'],
            'allocations.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'treasury_account_id' => 'compte', 'paid_on' => 'date', 'method' => 'mode de paiement', 'amount' => 'montant',
            'exchange_rate' => 'taux de change', 'customer_id' => 'client', 'supplier_id' => 'fournisseur',
            'transaction_category_id' => 'catégorie', 'payee' => 'bénéficiaire', 'allocations.*' => 'montant imputé',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['amount', 'exchange_rate']);
        $this->merge([
            'allocations' => collect($this->input('allocations', []))
                ->map(fn ($v) => $v === null || $v === '' ? null : str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim((string) $v)))
                ->all(),
        ]);
    }
}
