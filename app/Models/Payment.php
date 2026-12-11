<?php

namespace App\Models;

use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Opération de trésorerie : règlement client, paiement fournisseur, recette, dépense ou jambe de virement.
 * Montant dans la devise du compte + contre-valeur en monnaie de l'entreprise. Jamais supprimée : annulée.
 */
class Payment extends Model
{
    use BelongsToCompany, RecordsActivity;

    public const STATUS_VALIDATED = 'validated';

    public const STATUS_CANCELLED = 'cancelled';

    protected $attributes = ['status' => self::STATUS_VALIDATED, 'exchange_rate' => 1];

    protected $fillable = [
        'number', 'kind', 'status', 'treasury_account_id', 'customer_id', 'supplier_id', 'employee_id', 'transaction_category_id',
        'transfer_payment_id', 'user_id', 'paid_on', 'method', 'amount', 'currency', 'exchange_rate', 'amount_company',
        'payee', 'reference', 'notes', 'cancelled_at', 'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PaymentKind::class,
            'method' => PaymentMethod::class,
            'paid_on' => 'date',
            'amount' => 'decimal:2',
            'exchange_rate' => 'decimal:6',
            'amount_company' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function auditLabel(): string
    {
        return $this->kind->label().' '.$this->number;
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TreasuryAccount::class, 'treasury_account_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class, 'transaction_category_id');
    }

    public function transferPayment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'transfer_payment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function scopeValidated(Builder $query): void
    {
        $query->where('status', self::STATUS_VALIDATED);
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /** Montant signé (+ entrée, − sortie) dans la devise du compte. */
    public function signedAmount(): float
    {
        return $this->kind->isIncoming() ? (float) $this->amount : -(float) $this->amount;
    }

    /** Client, fournisseur ou bénéficiaire libre. */
    public function counterparty(): string
    {
        return $this->customer?->name ?? $this->supplier?->name ?? ($this->employee_id ? $this->employee?->fullName() : null) ?? $this->payee
            ?? ($this->kind->isTransfer() ? $this->transferPayment?->account?->name : null) ?? '—';
    }
}
