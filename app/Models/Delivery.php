<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bon de livraison : validé dès sa création (le stock sort immédiatement).
 * Une erreur se corrige en l'annulant : le stock est remis en place par un mouvement inverse.
 */
class Delivery extends Model
{
    use BelongsToCompany, RecordsActivity;

    public const STATUS_VALIDATED = 'validated';

    public const STATUS_CANCELLED = 'cancelled';

    protected $attributes = ['status' => self::STATUS_VALIDATED];

    protected $fillable = [
        'number', 'status', 'sale_id', 'customer_id', 'warehouse_id', 'user_id', 'delivered_on',
        'carrier', 'notes', 'cancelled_at', 'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'delivered_on' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public function auditLabel(): string
    {
        return 'Bon de livraison '.$this->number;
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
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

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DeliveryLine::class)->orderBy('id');
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }
}
