<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;

/**
 * Cotisation ou retenue paramétrable (taux salarial / patronal, plafond mensuel).
 */
class PayrollContribution extends Model
{
    use BelongsToCompany, RecordsActivity;

    /** Valeurs par défaut (Sénégal) : à vérifier et ajuster par l'entreprise. */
    public const DEFAULTS = [
        ['name' => 'IPRES — régime général', 'kind' => 'social', 'employee_rate' => 5.6, 'employer_rate' => 8.4, 'ceiling' => 432000, 'is_active' => true],
        ['name' => 'IPRES — régime cadres', 'kind' => 'social', 'employee_rate' => 2.4, 'employer_rate' => 3.6, 'ceiling' => 1296000, 'is_active' => false],
        ['name' => 'CSS — prestations familiales', 'kind' => 'social', 'employee_rate' => 0, 'employer_rate' => 7, 'ceiling' => 63000, 'is_active' => true],
        ['name' => 'CSS — accidents du travail', 'kind' => 'social', 'employee_rate' => 0, 'employer_rate' => 1, 'ceiling' => 63000, 'is_active' => true],
        ['name' => 'Impôt sur le revenu (retenue)', 'kind' => 'tax', 'employee_rate' => 0, 'employer_rate' => 0, 'ceiling' => null, 'is_active' => false],
        ['name' => 'Contribution forfaitaire employeur (CFCE)', 'kind' => 'tax', 'employee_rate' => 0, 'employer_rate' => 3, 'ceiling' => null, 'is_active' => true],
    ];

    protected $attributes = ['kind' => 'social', 'employee_rate' => 0, 'employer_rate' => 0, 'is_active' => true];

    protected $fillable = ['name', 'kind', 'employee_rate', 'employer_rate', 'ceiling', 'is_active'];

    protected function casts(): array
    {
        return ['employee_rate' => 'decimal:3', 'employer_rate' => 'decimal:3', 'ceiling' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function auditLabel(): string
    {
        return $this->name;
    }

    /** Crée les cotisations par défaut si l'entreprise n'en a aucune. */
    public static function ensureDefaults(int $companyId): void
    {
        if (static::withoutGlobalScope('company')->where('company_id', $companyId)->exists()) {
            return;
        }
        foreach (self::DEFAULTS as $row) {
            (new static)->forceFill([...$row, 'company_id' => $companyId])->save();
        }
    }
}
