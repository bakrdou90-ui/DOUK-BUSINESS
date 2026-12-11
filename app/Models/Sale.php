<?php

namespace App\Models;

use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Document de vente : devis ou commande client (colonne « type »).
 * Les montants sont toujours recalculés côté serveur (SaleCalculator).
 */
class Sale extends Model
{
    use BelongsToCompany, HasFactory, RecordsActivity;

    protected $attributes = [
        'status' => 'draft',
        'subtotal' => 0,
        'tax_total' => 0,
        'total' => 0,
    ];

    protected $fillable = [
        'type', 'number', 'status', 'customer_id', 'quote_id', 'warehouse_id', 'user_id',
        'issued_on', 'due_on', 'customer_reference', 'subtotal', 'tax_total', 'total', 'notes',
        'confirmed_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => SaleType::class,
            'status' => SaleStatus::class,
            'issued_on' => 'date',
            'due_on' => 'date',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function auditLabel(): string
    {
        return $this->type->label().' '.$this->number;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'quote_id');
    }

    /** Commande issue de ce devis. */
    public function order(): HasOne
    {
        return $this->hasOne(Sale::class, 'quote_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleLine::class)->orderBy('position')->orderBy('id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function scopeOfType(Builder $query, SaleType $type): void
    {
        $query->where('type', $type);
    }

    public function isQuote(): bool
    {
        return $this->type === SaleType::Quote;
    }

    public function isOrder(): bool
    {
        return $this->type === SaleType::Order;
    }

    /** Seuls les brouillons (et les devis envoyés, pas encore acceptés) sont modifiables. */
    public function isEditable(): bool
    {
        return $this->status === SaleStatus::Draft
            || ($this->isQuote() && $this->status === SaleStatus::Sent);
    }

    public function canBeDelivered(): bool
    {
        return $this->isOrder() && in_array($this->status, [SaleStatus::Confirmed, SaleStatus::PartiallyDelivered], true);
    }

    public function isExpired(): bool
    {
        return $this->isQuote() && $this->due_on !== null
            && in_array($this->status, [SaleStatus::Draft, SaleStatus::Sent], true)
            && $this->due_on->endOfDay()->isPast();
    }
}
