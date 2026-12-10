<?php

namespace App\Actions\Sales;

use App\Enums\SaleStatus;
use App\Enums\SaleType;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleCalculator;
use App\Services\SequenceService;
use App\Support\CurrentCompany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Création et modification d'un devis ou d'une commande avec ses lignes.
 */
class SaveSale
{
    public function __construct(
        private readonly SaleCalculator $calculator,
        private readonly SequenceService $sequences,
        private readonly CurrentCompany $company,
    ) {}

    /**
     * @param  array<string, mixed>  $data  données validées (dont « lines »)
     */
    public function create(SaleType $type, array $data): Sale
    {
        return DB::transaction(function () use ($type, $data) {
            $this->assertCustomerIsActive((int) $data['customer_id']);
            $issuedOn = Carbon::parse($data['issued_on']);

            $sale = Sale::create([
                ...$this->header($data),
                'type' => $type,
                'number' => $this->sequences->next($this->company->id(), $type->sequence(), $issuedOn),
                'status' => SaleStatus::Draft,
                'user_id' => auth()->id(),
            ]);

            $this->syncLines($sale, $data['lines']);

            return $sale;
        });
    }

    public function update(Sale $sale, array $data): Sale
    {
        if (! $sale->isEditable()) {
            throw new BusinessRuleException("Ce document ({$sale->status->label()}) ne peut plus être modifié.");
        }

        return DB::transaction(function () use ($sale, $data) {
            if ((int) $data['customer_id'] !== $sale->customer_id) {
                $this->assertCustomerIsActive((int) $data['customer_id']);
            }

            $sale->fill($this->header($data))->save();
            $sale->lines()->delete();
            $this->syncLines($sale, $data['lines']);

            return $sale;
        });
    }

    /**
     * Copie des lignes vers un nouveau document (transformation d'un devis en commande).
     *
     * @param  array<string, mixed>  $header
     */
    public function copy(Sale $source, SaleType $type, array $header = []): Sale
    {
        $sale = Sale::create([
            'type' => $type,
            'number' => $this->sequences->next($source->company_id, $type->sequence()),
            'status' => SaleStatus::Draft,
            'customer_id' => $source->customer_id,
            'quote_id' => $source->isQuote() ? $source->id : $source->quote_id,
            'warehouse_id' => $source->warehouse_id,
            'user_id' => auth()->id(),
            'issued_on' => now()->toDateString(),
            'customer_reference' => $source->customer_reference,
            'notes' => $source->notes,
            ...$header,
        ]);

        $this->syncLines($sale, $source->lines->map(fn ($line) => $line->only([
            'product_id', 'description', 'unit', 'quantity', 'unit_price', 'discount_rate', 'tax_rate',
        ]))->all());

        return $sale;
    }

    private function header(array $data): array
    {
        return [
            'customer_id' => $data['customer_id'],
            'warehouse_id' => $data['warehouse_id'] ?? null,
            'issued_on' => $data['issued_on'],
            'due_on' => $data['due_on'] ?? null,
            'customer_reference' => $data['customer_reference'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function syncLines(Sale $sale, array $lines): void
    {
        $products = Product::whereIn('id', collect($lines)->pluck('product_id')->filter()->unique())->get()->keyBy('id');
        $saved = [];

        foreach (array_values($lines) as $position => $line) {
            $product = isset($line['product_id']) ? $products->get($line['product_id']) : null;
            $quantity = (float) $line['quantity'];
            $unitPrice = (float) $line['unit_price'];
            $discount = (float) ($line['discount_rate'] ?? 0);
            $taxRate = (float) ($line['tax_rate'] ?? 0);

            $saved[] = $sale->lines()->create([
                'product_id' => $product?->id,
                'position' => $position,
                'description' => trim((string) ($line['description'] ?? '')) ?: (string) $product?->name,
                'unit' => ($line['unit'] ?? null) ?: $product?->unit,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_rate' => $discount,
                'tax_rate' => $taxRate,
                ...$this->calculator->line($quantity, $unitPrice, $discount, $taxRate),
            ]);
        }

        $sale->update($this->calculator->totals($saved));
    }

    private function assertCustomerIsActive(int $customerId): void
    {
        if (! Customer::whereKey($customerId)->where('is_active', true)->exists()) {
            throw new BusinessRuleException('Ce client est désactivé : réactivez-le avant de lui vendre.', 'customer_id');
        }
    }
}
