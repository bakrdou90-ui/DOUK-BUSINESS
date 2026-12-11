<?php

namespace App\Models;

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Facture client, avoir client ou facture fournisseur (colonne « kind »).
 * Brouillon sans numéro ; le numéro est attribué à l'émission, après quoi la facture est figée.
 */
class Invoice extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected $attributes = [
        'status' => 'draft', 'subtotal' => 0, 'tax_total' => 0, 'total' => 0, 'amount_paid' => 0, 'stock_moved' => false,
    ];

    protected $fillable = [
        'kind', 'number', 'status', 'customer_id', 'supplier_id', 'sale_id', 'purchase_order_id', 'credited_invoice_id',
        'warehouse_id', 'user_id', 'issued_on', 'due_on', 'reference', 'subtotal', 'tax_total', 'total', 'amount_paid',
        'stock_moved', 'notes', 'issued_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => InvoiceKind::class,
            'status' => InvoiceStatus::class,
            'issued_on' => 'date',
            'due_on' => 'date',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'stock_moved' => 'boolean',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function auditLabel(): string
    {
        return $this->kind->label().' '.($this->number ?? 'brouillon #'.$this->id);
    }

    public function displayNumber(): string
    {
        return $this->number ?? 'Brouillon';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /** Client ou fournisseur selon la nature de la facture. */
    public function partner(): Customer|Supplier|null
    {
        return $this->kind->isPurchase() ? $this->supplier : $this->customer;
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creditedInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'credited_invoice_id');
    }

    public function creditNote(): HasOne
    {
        return $this->hasOne(Invoice::class, 'credited_invoice_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('position')->orderBy('id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function scopeOfKind(Builder $query, InvoiceKind|array $kind): void
    {
        $query->whereIn('kind', is_array($kind) ? $kind : [$kind]);
    }

    /** Factures émises restant à payer. */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', InvoiceStatus::open());
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->open()->whereNotNull('due_on')->whereDate('due_on', '<', now()->toDateString());
    }

    public function isDraft(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    public function isCreditNote(): bool
    {
        return $this->kind === InvoiceKind::CreditNote;
    }

    public function balance(): float
    {
        return max(0, round((float) $this->total - (float) $this->amount_paid, 2));
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, InvoiceStatus::open(), true)
            && $this->due_on !== null && $this->due_on->endOfDay()->isPast();
    }

    public function statusLabel(): string
    {
        return $this->isCreditNote() && $this->status === InvoiceStatus::Paid ? 'Imputé' : $this->status->label();
    }
}
