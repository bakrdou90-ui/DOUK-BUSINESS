<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bon de réception (BR) : validé dès sa création, le stock entre au coût d'achat de la commande.
 * Une erreur se corrige en l'annulant (sortie de stock inverse).
 */
class Receipt extends Model
{
    use BelongsToCompany, RecordsActivity;

    public const STATUS_VALIDATED = 'validated';

    public const STATUS_CANCELLED = 'cancelled';

    protected $attributes = ['status' => self::STATUS_VALIDATED];

    protected $fillable = [
        'number', 'status', 'purchase_order_id', 'supplier_id', 'warehouse_id', 'user_id', 'received_on',
        'delivery_note', 'notes', 'cancelled_at', 'cancelled_by',
    ];

    protected function casts(): array
    {
        return ['received_on' => 'date', 'cancelled_at' => 'datetime'];
    }

    public function auditLabel(): string
    {
        return 'Bon de réception '.$this->number;
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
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

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ReceiptLine::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function totalCost(): float
    {
        return round($this->lines->sum(fn ($l) => (float) $l->quantity * (float) $l->unit_cost), 2);
    }
}
