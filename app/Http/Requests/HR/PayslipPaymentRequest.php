<?php

namespace App\Http\Requests\HR;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayslipPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('payslip')) && $this->user()->can('create', Payment::class);
    }

    public function rules(): array
    {
        return [
            'treasury_account_id' => ['required', Rule::exists('treasury_accounts', 'id')->where('company_id', app(CurrentCompany::class)->id())],
            'paid_on' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['treasury_account_id' => 'compte', 'paid_on' => 'date de paiement', 'method' => 'mode de paiement'];
    }
}
