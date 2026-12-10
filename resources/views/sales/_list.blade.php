{{-- Liste de devis / commandes. Variables : $sales, $showCustomer (bool), $showType (bool) --}}
<div class="table-wrapper">
    <table class="table table-stack">
        <thead>
            <tr>
                <th>Numéro</th>
                @if ($showType ?? false)<th>Document</th>@endif
                <th>Date</th>
                @if ($showCustomer ?? true)<th>Client</th>@endif
                <th class="text-right">Total TTC</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($sales as $sale)
                <tr>
                    <td><a href="{{ route('sales.'.$sale->type->slug().'.show', $sale) }}"><strong>{{ $sale->number }}</strong></a>
                        @if ($sale->customer_reference)<br><small class="text-muted">Réf. {{ $sale->customer_reference }}</small>@endif
                    </td>
                    @if ($showType ?? false)<td>{{ $sale->type->label() }}</td>@endif
                    <td>{{ $sale->issued_on->format('d/m/Y') }}</td>
                    @if ($showCustomer ?? true)<td>{{ $sale->customer->name }}</td>@endif
                    <td class="text-right">{{ App\Support\Format::money($sale->total) }}</td>
                    <td>
                        <span class="pill {{ $sale->status->pill() }}">{{ $sale->status->label() }}</span>
                        @if ($sale->isExpired())<span class="pill pill-warning">Expiré</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Aucun document.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
