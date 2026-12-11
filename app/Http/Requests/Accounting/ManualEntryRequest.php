<?php

namespace App\Http\Requests\Accounting;

use App\Models\JournalEntry;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManualEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', JournalEntry::class);
    }

    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'journal' => ['required', Rule::exists('journals', 'code')->where('company_id', $companyId)],
            'entry_date' => ['required', 'date'],
            'label' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
            'lines' => ['required', 'array', 'min:2', 'max:100'],
            'lines.*.ledger_account_id' => ['required', Rule::exists('ledger_accounts', 'id')->where('company_id', $companyId)->where('is_active', true)],
            'lines.*.label' => ['nullable', 'string', 'max:255'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
        ];
    }

    public function attributes(): array
    {
        return ['journal' => 'journal', 'entry_date' => 'date', 'label' => 'libellé', 'lines.*.ledger_account_id' => 'compte',
            'lines.*.debit' => 'débit', 'lines.*.credit' => 'crédit'];
    }

    public function messages(): array
    {
        return ['lines.min' => 'Une écriture comporte au moins deux lignes.'];
    }

    protected function prepareForValidation(): void
    {
        $number = fn ($v) => $v === null || $v === '' ? null : str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim((string) $v));
        $this->merge(['lines' => collect($this->input('lines', []))
            ->filter(fn ($l) => is_array($l) && filled($l['ledger_account_id'] ?? null))
            ->map(fn ($l) => [...$l, 'debit' => $number($l['debit'] ?? null), 'credit' => $number($l['credit'] ?? null)])
            ->values()->all()]);
    }
}
