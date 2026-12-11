<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'kind' => $this->kind->value,
            'kind_label' => $this->kind->label(),
            'status' => $this->status,
            'paid_on' => $this->paid_on->toDateString(),
            'account' => $this->whenLoaded('account', fn () => ['id' => $this->account->id, 'name' => $this->account->name]),
            'counterparty' => $this->counterparty(),
            'customer_id' => $this->customer_id,
            'supplier_id' => $this->supplier_id,
            'method' => $this->method?->value,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'amount_company' => (float) $this->amount_company,
            'reference' => $this->reference,
            'allocations' => $this->whenLoaded('allocations', fn () => $this->allocations->map(fn ($a) => [
                'invoice_id' => $a->invoice_id, 'invoice_number' => $a->invoice?->number, 'amount' => (float) $a->amount,
            ])),
        ];
    }
}
