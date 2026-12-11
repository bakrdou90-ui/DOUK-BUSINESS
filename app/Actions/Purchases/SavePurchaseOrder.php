<?php

namespace App\Actions\Purchases;

use App\Enums\PurchaseStatus;
use App\Enums\SequenceType;
use App\Exceptions\BusinessRuleException;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\DocumentLines;
use App\Services\SequenceService;
use App\Support\CurrentCompany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Commande fournisseur : création, modification (brouillon), confirmation, annulation, copie.
 */
class SavePurchaseOrder
{
    public function __construct(
        private readonly DocumentLines $lines,
        private readonly SequenceService $sequences,
        private readonly CurrentCompany $company,
    ) {}

    public function create(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            $this->assertSupplierIsActive((int) $data['supplier_id']);

            $order = PurchaseOrder::create([
                ...$this->header($data),
                'number' => $this->sequences->next($this->company->id(), SequenceType::PurchaseOrder, Carbon::parse($data['ordered_on'])),
                'status' => PurchaseStatus::Draft,
                'user_id' => auth()->id(),
            ]);
            $this->lines->sync($order, $data['lines']);

            return $order;
        });
    }

    public function update(PurchaseOrder $order, array $data): PurchaseOrder
    {
        if (! $order->isEditable()) {
            throw new BusinessRuleException("Cette commande ({$order->status->label()}) ne peut plus être modifiée.");
        }

        return DB::transaction(function () use ($order, $data) {
            if ((int) $data['supplier_id'] !== $order->supplier_id) {
                $this->assertSupplierIsActive((int) $data['supplier_id']);
            }
            $order->fill($this->header($data))->save();
            $this->lines->sync($order, $data['lines']);

            return $order;
        });
    }

    public function copy(PurchaseOrder $source): PurchaseOrder
    {
        return DB::transaction(function () use ($source) {
            $order = PurchaseOrder::create([
                'number' => $this->sequences->next($source->company_id, SequenceType::PurchaseOrder),
                'supplier_id' => $source->supplier_id,
                'warehouse_id' => $source->warehouse_id,
                'user_id' => auth()->id(),
                'ordered_on' => now()->toDateString(),
                'notes' => $source->notes,
            ]);
            $this->lines->sync($order, DocumentLines::copyable($source->loadMissing('lines')));

            return $order;
        });
    }

    public function confirm(PurchaseOrder $order): PurchaseOrder
    {
        if ($order->status !== PurchaseStatus::Draft) {
            throw new BusinessRuleException('Seule une commande en brouillon peut être confirmée.');
        }
        if (! $order->lines()->exists()) {
            throw new BusinessRuleException('La commande ne contient aucune ligne.');
        }
        $order->update(['status' => PurchaseStatus::Confirmed, 'confirmed_at' => now()]);

        return $order;
    }

    public function cancel(PurchaseOrder $order): PurchaseOrder
    {
        if (! in_array($order->status, [PurchaseStatus::Draft, PurchaseStatus::Confirmed], true)) {
            throw new BusinessRuleException('Une commande déjà reçue (même en partie) ne peut pas être annulée : annulez d\'abord ses réceptions.');
        }
        $order->update(['status' => PurchaseStatus::Cancelled, 'cancelled_at' => now()]);

        return $order;
    }

    /** Recalcule l'état de réception à partir des quantités reçues. */
    public function refreshReceiptStatus(PurchaseOrder $order): void
    {
        $lines = $order->lines()->get();
        $received = $lines->sum(fn ($l) => (float) $l->received_quantity);
        $complete = $lines->every(fn ($l) => $l->remainingQuantity() <= 0);

        $order->update(['status' => match (true) {
            $received <= 0 => PurchaseStatus::Confirmed,
            $complete => PurchaseStatus::Received,
            default => PurchaseStatus::PartiallyReceived,
        }]);
    }

    private function header(array $data): array
    {
        return [
            'supplier_id' => $data['supplier_id'],
            'warehouse_id' => $data['warehouse_id'] ?? null,
            'ordered_on' => $data['ordered_on'],
            'expected_on' => $data['expected_on'] ?? null,
            'supplier_reference' => $data['supplier_reference'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function assertSupplierIsActive(int $supplierId): void
    {
        if (! Supplier::whereKey($supplierId)->where('is_active', true)->exists()) {
            throw new BusinessRuleException('Ce fournisseur est désactivé : réactivez-le avant de lui commander.', 'supplier_id');
        }
    }
}
