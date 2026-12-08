<div class="table-wrapper">
    <table class="table table-stack">
        <thead>
            <tr>
                <th>Date</th>
                @if ($showProduct ?? true)<th>Produit</th>@endif
                <th>Dépôt</th><th>Type</th><th class="text-right">Quantité</th><th class="text-right">Solde</th><th>Référence / note</th><th>Par</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr>
                    <td>{{ App\Support\Format::datetime($movement->created_at) }}</td>
                    @if ($showProduct ?? true)
                        <td><a href="{{ route('products.show', $movement->product_id) }}">{{ $movement->product->name }}</a></td>
                    @endif
                    <td>{{ $movement->warehouse->name }}</td>
                    <td><span class="pill pill-{{ $movement->quantity >= 0 ? 'success' : 'danger' }}">{{ $movement->type->label() }}</span></td>
                    <td class="text-right {{ $movement->quantity >= 0 ? 'qty-in' : 'qty-out' }}">{{ $movement->quantity > 0 ? '+' : '' }}{{ App\Support\Format::quantity($movement->quantity) }}</td>
                    <td class="text-right">{{ App\Support\Format::quantity($movement->balance_after) }}</td>
                    <td>{{ collect([$movement->reference, $movement->note])->filter()->implode(' · ') ?: '—' }}</td>
                    <td>{{ $movement->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Aucun mouvement.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
