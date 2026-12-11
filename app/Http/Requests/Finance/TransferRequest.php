<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Models\Payment;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferRequest extends FormRequest
{
    use NormalizesNumbers;

    public function authorize(): bool
    {
        return $this->user()->can('create', Payment::class);
    }

    public function rules(): array
    {
        $account = Rule::exists('treasury_accounts', 'id')->where('company_id', app(CurrentCompany::class)->id());

        return [
            'from_account_id' => ['required', $account],
            'to_account_id' => ['required', $account, 'different:from_account_id'],
            'paid_on' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'amount_received' => ['nullable', 'numeric', 'gt:0', 'max:9999999999999'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['from_account_id' => 'compte de départ', 'to_account_id' => 'compte d\'arrivée', 'paid_on' => 'date',
            'amount' => 'montant', 'amount_received' => 'montant reçu'];
    }

    public function messages(): array
    {
        return ['to_account_id.different' => 'Choisissez deux comptes différents.'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['amount', 'amount_received']);
    }
}
