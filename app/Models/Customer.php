<?php

namespace App\Models;

use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Enums\SequenceType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\IsBusinessPartner;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use BelongsToCompany, HasFactory, IsBusinessPartner, RecordsActivity, SoftDeletes;

    public const SEQUENCE = SequenceType::Customer;

    protected $attributes = [
        'type' => 'company',
        'credit_limit' => 0,
        'payment_terms' => 0,
        'is_active' => true,
    ];

    protected $fillable = [
        'code', 'type', 'name', 'contact_name', 'phone', 'email', 'address', 'city', 'tax_id',
        'credit_limit', 'payment_terms', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return $this->partnerCasts() + ['credit_limit' => 'decimal:2'];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /** Montant des commandes confirmées (non annulées). */
    public function ordersTotal(): float
    {
        return (float) $this->sales()
            ->where('type', SaleType::Order)
            ->whereIn('status', [SaleStatus::Confirmed, SaleStatus::PartiallyDelivered, SaleStatus::Delivered])
            ->sum('total');
    }
}
