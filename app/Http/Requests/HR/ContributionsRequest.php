<?php

namespace App\Http\Requests\HR;

use App\Models\PayrollContribution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContributionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', PayrollContribution::class);
    }

    public function rules(): array
    {
        return [
            'contributions' => ['array'],
            'contributions.*.name' => ['required', 'string', 'max:255'],
            'contributions.*.kind' => ['required', Rule::in(['social', 'tax'])],
            'contributions.*.employee_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'contributions.*.employer_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'contributions.*.ceiling' => ['nullable', 'numeric', 'min:0'],
            'contributions.*.is_active' => ['boolean'],
            'new.name' => ['nullable', 'string', 'max:255'],
            'new.kind' => ['nullable', Rule::in(['social', 'tax'])],
            'new.employee_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'new.employer_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'new.ceiling' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return ['contributions.*.employee_rate' => 'taux salarial', 'contributions.*.employer_rate' => 'taux patronal', 'contributions.*.ceiling' => 'plafond'];
    }

    protected function prepareForValidation(): void
    {
        $n = fn ($v) => $v === null || $v === '' ? null : str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim((string) $v));
        $this->merge([
            'contributions' => collect($this->input('contributions', []))->map(fn ($c) => [
                ...$c, 'employee_rate' => $n($c['employee_rate'] ?? 0) ?? 0, 'employer_rate' => $n($c['employer_rate'] ?? 0) ?? 0,
                'ceiling' => $n($c['ceiling'] ?? null), 'is_active' => filter_var($c['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ])->all(),
            'new' => [
                'name' => trim((string) $this->input('new.name')) ?: null,
                'kind' => $this->input('new.kind', 'social'),
                'employee_rate' => $n($this->input('new.employee_rate')),
                'employer_rate' => $n($this->input('new.employer_rate')),
                'ceiling' => $n($this->input('new.ceiling')),
            ],
        ]);
    }
}
