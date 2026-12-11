<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected $attributes = ['status' => 'pending'];

    protected $fillable = ['employee_id', 'type', 'starts_on', 'ends_on', 'days', 'status', 'reason', 'user_id', 'decided_by', 'decided_at', 'decision_note'];

    protected function casts(): array
    {
        return [
            'type' => LeaveType::class,
            'status' => LeaveStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'days' => 'decimal:1',
            'decided_at' => 'datetime',
        ];
    }

    public function auditLabel(): string
    {
        return 'Congé de '.$this->employee?->fullName();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
