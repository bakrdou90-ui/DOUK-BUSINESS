{{-- Liste de commandes fournisseurs. Variables : $orders, $showSupplier (bool) --}}
<div class="table-wrapper">
    <table class="table table-stack">
        <thead>
            <tr><th>Numéro</th><th>Date</th>@if ($showSupplier ?? true)<th>Fournisseur</th>@endif<th>Livraison prévue</th><th class="text-right">Total TTC</th><th>Statut</th></tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a href="{{ route('purchases.orders.show', $order) }}"><strong>{{ $order->number }}</strong></a>
                        @if ($order->supplier_reference)<br><small class="text-muted">Réf. {{ $order->supplier_reference }}</small>@endif
                    </td>
                    <td>{{ $order->ordered_on->format('d/m/Y') }}</td>
                    @if ($showSupplier ?? true)<td>{{ $order->supplier->name }}</td>@endif
                    <td>{{ $order->expected_on?->format('d/m/Y') ?? '—' }}</td>
                    <td class="text-right">{{ App\Support\Format::money($order->total) }}</td>
                    <td><span class="pill {{ $order->status->pill() }}">{{ $order->status->label() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Aucune commande fournisseur.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
