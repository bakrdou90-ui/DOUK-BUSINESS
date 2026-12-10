<?php

namespace App\Models;

use App\Enums\SequenceType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\IsBusinessPartner;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
}
