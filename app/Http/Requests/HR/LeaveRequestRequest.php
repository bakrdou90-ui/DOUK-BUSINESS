<?php

namespace App\Http\Requests\HR;

use App\Enums\LeaveType;
use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Models\LeaveRequest;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveRequestRequest extends FormRequest
{
    use NormalizesNumbers;

    public function authorize(): bool
    {
        return $this->user()->can('create', LeaveRequest::class);
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', Rule::exists('employees', 'id')->where('company_id', app(CurrentCompany::class)->id())->whereNull('deleted_at')],
            'type' => ['required', Rule::enum(LeaveType::class)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'days' => ['nullable', 'numeric', 'gt:0', 'max:366'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['employee_id' => 'employé', 'type' => 'type de congé', 'starts_on' => 'premier jour', 'ends_on' => 'dernier jour', 'days' => 'nombre de jours', 'reason' => 'motif'];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeNumbers(['days']);
    }
}
