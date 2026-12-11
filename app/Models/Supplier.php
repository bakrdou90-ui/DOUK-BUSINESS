<?php

namespace App\Models;

use App\Enums\SequenceType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\IsBusinessPartner;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Fournisseur. Les bons de commande et réceptions arrivent en phase 5 (achats).
 */
class Supplier extends Model
{
    use BelongsToCompany, HasFactory, IsBusinessPartner, RecordsActivity, SoftDeletes;

    public const SEQUENCE = SequenceType::Supplier;

    protected $attributes = [
        'type' => 'company',
        'payment_terms' => 0,
        'is_active' => true,
    ];

    protected $fillable = [
        'code', 'type', 'name', 'contact_name', 'phone', 'email', 'address', 'city', 'tax_id',
        'payment_terms', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return $this->partnerCasts();
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Reste à payer sur les factures fournisseurs émises. */
    public function balance(): float
    {
        $open = $this->invoices()->open();

        return round((float) (clone $open)->sum('total') - (float) (clone $open)->sum('amount_paid'), 2);
    }
}
