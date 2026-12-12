<?php

namespace App\Models;

use App\Enums\PayslipStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Bulletin de paie mensuel. Brouillon modifiable ; validé : numéroté et comptabilisé ; payé : relié au décaissement.
 */
class Payslip extends Model
{
    use BelongsToCompany, RecordsActivity;

    /** Le détail des cotisations est recalculé à chaque modification : les totaux suffisent dans le journal d'audit. */
    protected array $auditExclude = ['details'];

    protected $attributes = ['status' => 'draft', 'overtime' => 0, 'bonuses' => 0, 'allowances' => 0, 'advances' => 0];

    protected $fillable = [
        'employee_id', 'number', 'period', 'status', 'base_salary', 'overtime', 'bonuses', 'allowances', 'advances', 'gross',
        'employee_contributions', 'employer_contributions', 'income_tax', 'net_pay', 'details', 'notes', 'payment_id', 'user_id',
        'validated_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PayslipStatus::class,
            'base_salary' => 'decimal:2', 'overtime' => 'decimal:2', 'bonuses' => 'decimal:2', 'allowances' => 'decimal:2',
            'advances' => 'decimal:2', 'gross' => 'decimal:2', 'employee_contributions' => 'decimal:2',
            'employer_contributions' => 'decimal:2', 'income_tax' => 'decimal:2', 'net_pay' => 'decimal:2',
            'details' => 'array',
            'validated_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function auditLabel(): string
    {
        return 'Bulletin '.($this->number ?? $this->period).' — '.$this->employee?->fullName();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function periodStart(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $this->period.'-01')->startOfDay();
    }

    public function periodEnd(): Carbon
    {
        return $this->periodStart()->endOfMonth()->startOfDay();
    }

    public function periodLabel(): string
    {
        return ucfirst($this->periodStart()->locale('fr')->translatedFormat('F Y'));
    }

    /** Coût total pour l'employeur. */
    public function employerCost(): float
    {
        return round((float) $this->gross + (float) $this->allowances + (float) $this->employer_contributions, 2);
    }
}
