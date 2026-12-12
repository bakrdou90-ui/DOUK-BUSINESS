<?php

namespace App\Models;

use App\Enums\CompanyRole;
use App\Enums\ContractType;
use App\Enums\CustomerType;
use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\PayslipStatus;
use App\Enums\ProductType;
use App\Enums\PurchaseStatus;
use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Enums\UserStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrée du journal d'audit (non modifiable).
 */
class ActivityLog extends Model
{
    use BelongsToCompany;

    public const UPDATED_AT = null;

    protected $fillable = [
        'company_id', 'user_id', 'event', 'subject_type', 'subject_id', 'subject_label', 'changes', 'ip_address',
    ];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Le journal d\'audit ne peut pas être modifié.'));
        static::deleting(fn () => throw new \LogicException('Le journal d\'audit ne peut pas être supprimé.'));
    }

    /** Les événements de plateforme (comptes utilisateurs) n'ont pas d'entreprise. */
    public function requiresCompany(): bool
    {
        return false;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventLabel(): string
    {
        return match ($this->event) {
            'created' => 'Création',
            'updated' => 'Modification',
            'deleted' => 'Suppression',
            'restored' => 'Restauration',
            default => ucfirst($this->event),
        };
    }

    /**
     * Valeur lisible pour l'affichage : libellés des listes, oui/non, nombres à la française.
     */
    public static function displayValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        // Valeurs structurées (ex. détail des cotisations d'un bulletin) : résumé, jamais de conversion brute
        if (is_array($value) || is_object($value)) {
            $count = is_countable($value) ? count($value) : 1;

            return $count.' '.($count > 1 ? 'lignes' : 'ligne');
        }
        if (is_bool($value) || in_array($field, ['is_active', 'is_default', 'track_stock', 'is_super_admin'], true)) {
            return $value ? 'oui' : 'non';
        }

        $enum = match ($field) {
            'role' => CompanyRole::tryFrom((string) $value),
            'status' => UserStatus::tryFrom((string) $value) ?? SaleStatus::tryFrom((string) $value)
                ?? PurchaseStatus::tryFrom((string) $value) ?? InvoiceStatus::tryFrom((string) $value)
                ?? LeaveStatus::tryFrom((string) $value) ?? PayslipStatus::tryFrom((string) $value),
            'kind' => InvoiceKind::tryFrom((string) $value),
            'type' => ProductType::tryFrom((string) $value) ?? SaleType::tryFrom((string) $value) ?? CustomerType::tryFrom((string) $value) ?? LeaveType::tryFrom((string) $value),
            'contract_type' => ContractType::tryFrom((string) $value),
            default => null,
        };
        if ($enum) {
            return $enum->label();
        }

        if (is_numeric($value) && in_array($field, ['purchase_price', 'sale_price', 'tax_rate', 'min_stock', 'credit_limit', 'subtotal', 'tax_total', 'total', 'amount_paid'], true)) {
            return Format::quantity($value);
        }

        return (string) $value;
    }

    public function subjectName(): string
    {
        return __('models.'.class_basename($this->subject_type));
    }
}
