<?php

namespace App\Http\Requests\Accounting;

use App\Models\LedgerAccount;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LedgerAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LedgerAccount::class);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'regex:/^[1-9][0-9]{2,11}$/', Rule::unique('ledger_accounts')->where('company_id', app(CurrentCompany::class)->id())],
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => 'numéro de compte', 'name' => 'intitulé'];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Le numéro de compte comporte de 3 à 12 chiffres et commence par la classe (1 à 9).'];
    }
}
