{{-- Lignes et totaux d'un document (lecture). Variables : $sale (tout document à lignes), $showDelivered (bool),
     $progressLabel / $progressField (par défaut « Livré » / delivered_quantity) --}}
<div class="table-wrapper">
    <table class="table table-stack">
        <thead>
            <tr>
                <th>Désignation</th>
                <th class="text-right">Quantité</th>
                <th class="text-right">Prix unit. HT</th>
                <th class="text-right">Remise</th>
                <th class="text-right">TVA</th>
                <th class="text-right">Total HT</th>
                @if ($showDelivered ?? false)<th class="text-right">{{ $progressLabel ?? 'Livré' }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->lines as $line)
                <tr>
                    <td>{{ $line->description }}
                        @if ($line->product)<br><small class="text-muted">{{ $line->product->sku }}</small>@endif
                    </td>
                    <td class="text-right nowrap">{{ App\Support\Format::quantity($line->quantity) }} {{ $line->unit }}</td>
                    <td class="text-right nowrap">{{ App\Support\Format::money($line->unit_price) }}</td>
                    <td class="text-right">{{ (float) $line->discount_rate > 0 ? App\Support\Format::quantity($line->discount_rate).' %' : '—' }}</td>
                    <td class="text-right">{{ App\Support\Format::quantity($line->tax_rate) }} %</td>
                    <td class="text-right nowrap">{{ App\Support\Format::money($line->total_ht) }}</td>
                    @if ($showDelivered ?? false)
                        <td class="text-right nowrap">
                            <span @class(['qty-in' => $line->remainingQuantity() <= 0])>{{ App\Support\Format::quantity($line->{$progressField ?? 'delivered_quantity'}) }}</span>
                            / {{ App\Support\Format::quantity($line->quantity) }}
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<dl class="totals">
    <dt>Total HT</dt><dd>{{ App\Support\Format::money($sale->subtotal) }}</dd>
    <dt>TVA</dt><dd>{{ App\Support\Format::money($sale->tax_total) }}</dd>
    <dt class="grand">Total TTC</dt><dd class="grand">{{ App\Support\Format::money($sale->total) }}</dd>
</dl>
