@extends('layouts.app')

@section('title', 'Réceptions')

@section('content')
    <x-page-header title="Bons de réception" subtitle="Chaque bon validé a fait entrer le stock dans le dépôt indiqué." />

    <section class="card">
        <x-search placeholder="Numéro de bon, de commande, BL ou fournisseur…">
            <select name="status" class="input input-auto" aria-label="État">
                <option value="">Tous</option>
                <option value="validated" @selected(request('status') === 'validated')>Validés</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>Annulés</option>
            </select>
            <x-per-page />
        </x-search>

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Bon</th><th>Date</th><th>Fournisseur</th><th>Commande</th><th>Dépôt</th><th>État</th></tr></thead>
                <tbody>
                    @forelse ($receipts as $receipt)
                        <tr>
                            <td><a href="{{ route('purchases.receipts.show', $receipt) }}"><strong>{{ $receipt->number }}</strong></a></td>
                            <td>{{ $receipt->received_on->format('d/m/Y') }}</td>
                            <td>{{ $receipt->supplier->name }}</td>
                            <td><a href="{{ route('purchases.orders.show', $receipt->purchaseOrder) }}">{{ $receipt->purchaseOrder->number }}</a></td>
                            <td>{{ $receipt->warehouse->name }}</td>
                            <td>@if ($receipt->isCancelled())<span class="pill pill-danger">Annulé</span>@else<span class="pill pill-success">Validé</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucune réception. Les réceptions se font depuis une commande fournisseur confirmée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $receipts->links() }}
    </section>
@endsection
