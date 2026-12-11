<?php

namespace App\Models;

use App\Enums\PurchaseStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Commande fournisseur (BCF). Les montants sont recalculés côté serveur (DocumentLines).
 */
class PurchaseOrder extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected $attributes = ['status' => 'draft', 'subtotal' => 0, 'tax_total' => 0, 'total' => 0];

    protected $fillable = [
        'number', 'status', 'supplier_id', 'warehouse_id', 'user_id', 'ordered_on', 'expected_on',
        'supplier_reference', 'subtotal', 'tax_total', 'total', 'notes', 'confirmed_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PurchaseStatus::class,
            'ordered_on' => 'date',
            'expected_on' => 'date',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function auditLabel(): string
    {
        return 'Commande fournisseur '.$this->number;
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class)->orderBy('position')->orderBy('id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function isEditable(): bool
    {
        return $this->status === PurchaseStatus::Draft;
    }

    public function canBeReceived(): bool
    {
        return in_array($this->status, [PurchaseStatus::Confirmed, PurchaseStatus::PartiallyReceived], true);
    }
}
