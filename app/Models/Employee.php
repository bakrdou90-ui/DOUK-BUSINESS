<?php

namespace App\Models;

use App\Enums\ContractType;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\SequenceType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use App\Services\SequenceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use BelongsToCompany, HasFactory, RecordsActivity, SoftDeletes;

    protected $attributes = ['contract_type' => 'cdi', 'base_salary' => 0, 'leave_days_per_month' => 2, 'is_active' => true];

    protected $fillable = [
        'code', 'first_name', 'last_name', 'job_title', 'department', 'contract_type', 'hired_on', 'left_on', 'base_salary',
        'leave_days_per_month', 'phone', 'email', 'address', 'birth_date', 'id_number', 'social_security_number', 'bank_account',
        'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'contract_type' => ContractType::class,
            'hired_on' => 'date',
            'left_on' => 'date',
            'birth_date' => 'date',
            'base_salary' => 'decimal:2',
            'leave_days_per_month' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Employee $employee) {
            $employee->code ??= app(SequenceService::class)->next($employee->company_id, SequenceType::Employee);
        });
    }

    public function auditLabel(): string
    {
        return $this->fullName();
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%")
            ->orWhere('code', 'like', "%{$term}%")->orWhere('job_title', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
    }

    /** Congés payés acquis depuis l'embauche (ou depuis la création de la fiche) moins ceux approuvés. */
    public function leaveBalance(): float
    {
        $start = $this->hired_on ?? $this->created_at;
        $months = $start ? max(0, (int) $start->diffInMonths(now())) : 0;
        $taken = (float) $this->leaveRequests()->where('status', LeaveStatus::Approved)->where('type', LeaveType::Paid)->sum('days');

        return round($months * (float) $this->leave_days_per_month - $taken, 1);
    }
}
