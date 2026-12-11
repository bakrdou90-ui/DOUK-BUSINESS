{{-- Liste de factures. Variables : $invoices, $purchase (bool), $showPartner (bool) --}}
<div class="table-wrapper">
    <table class="table table-stack">
        <thead>
            <tr>
                <th>Numéro</th><th>Date</th>
                @if ($showPartner ?? true)<th>{{ $purchase ? 'Fournisseur' : 'Client' }}</th>@endif
                <th>Échéance</th><th class="text-right">Total TTC</th><th class="text-right">Reste dû</th><th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td>
                        <a href="{{ route($invoice->kind->routePrefix().'.show', $invoice) }}"><strong>{{ $invoice->displayNumber() }}</strong></a>
                        @if ($invoice->isCreditNote())<span class="pill pill-muted">Avoir</span>@endif
                        @if ($invoice->reference)<br><small class="text-muted">Réf. {{ $invoice->reference }}</small>@endif
                    </td>
                    <td>{{ $invoice->issued_on->format('d/m/Y') }}</td>
                    @if ($showPartner ?? true)<td>{{ $invoice->partner()?->name }}</td>@endif
                    <td @class(['stock-low' => $invoice->isOverdue()])>{{ $invoice->due_on?->format('d/m/Y') ?? '—' }}</td>
                    <td class="text-right nowrap">{{ $invoice->isCreditNote() ? '−' : '' }}{{ App\Support\Format::money($invoice->total) }}</td>
                    <td class="text-right nowrap">{{ in_array($invoice->status, App\Enums\InvoiceStatus::open(), true) ? App\Support\Format::money($invoice->balance()) : '—' }}</td>
                    <td>
                        <span class="pill {{ $invoice->status->pill() }}">{{ $invoice->statusLabel() }}</span>
                        @if ($invoice->isOverdue())<span class="pill pill-danger">En retard</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Aucune facture.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
