<?php

namespace App\Http\Requests\Finance;

use App\Enums\TreasuryAccountType;
use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Models\TreasuryAccount;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TreasuryAccountRequest extends FormRequest
{
    use NormalizesNumbers;

    public function authorize(): bool
    {
        $account = $this->route('account');

        return $account ? $this->user()->can('update', $account) : $this->user()->can('create', TreasuryAccount::class);
    }

    public function rules(): array
    {
        $account = $this->route('account');

        return [
            'name' => ['required', 'string', 'max:255',
                Rule::unique('treasury_accounts')->where('company_id', app(CurrentCompany::class)->id())->ignore($account)],
            'type' => ['required', Rule::enum(TreasuryAccountType::class)],
            // La devise et le solde d'ouverture ne changent plus une fois des opérations saisies (contrôlé par l'action).
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'opening_balance' => ['nullable', 'numeric', 'min:-9999999999999', 'max:9999999999999'],
            'opened_on' => ['nullable', 'date'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'type' => 'type', 'currency' => 'devise', 'bank_name' => 'banque', 'account_number' => 'numéro de compte',
            'opening_balance' => 'solde d\'ouverture', 'opened_on' => 'date d\'ouverture'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['opening_balance']);
        $this->merge([
            'currency' => strtoupper(trim((string) $this->input('currency'))),
            'is_default' => $this->boolean('is_default'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }
}
