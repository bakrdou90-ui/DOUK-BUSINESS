@extends('layouts.app')

@section('title', 'Bon de réception '.$receipt->number)

@section('content')
    <x-page-header :title="'Bon de réception '.$receipt->number" :subtitle="$receipt->supplier->name.' · '.$receipt->received_on->format('d/m/Y')">
        <a href="{{ route('purchases.receipts.print', $receipt) }}" class="btn btn-light" target="_blank" rel="noopener">🖨 Imprimer</a>
        <a href="{{ route('purchases.orders.show', $receipt->purchaseOrder) }}" class="btn btn-light">Commande {{ $receipt->purchaseOrder->number }}</a>
    </x-page-header>

    @if ($receipt->isCancelled())
        <div class="alert alert-danger">Bon annulé le {{ App\Support\Format::datetime($receipt->cancelled_at) }} par {{ $receipt->canceller?->name ?? '—' }} : le stock a été retiré de « {{ $receipt->warehouse->name }} ».</div>
    @endif

    <div class="grid grid-sidebar">
        <section class="card">
            <h3 class="card-title">Articles reçus</h3>
            <table class="table table-stack">
                <thead><tr><th>Désignation</th><th class="text-right">Quantité</th><th class="text-right">Coût unitaire</th><th class="text-right">Valeur</th></tr></thead>
                <tbody>
                    @foreach ($receipt->lines as $line)
                        <tr>
                            <td>{{ $line->description }}</td>
                            <td class="text-right">{{ App\Support\Format::quantity($line->quantity) }} {{ $line->unit }}</td>
                            <td class="text-right">{{ App\Support\Format::money($line->unit_cost) }}</td>
                            <td class="text-right">{{ App\Support\Format::money((float) $line->quantity * (float) $line->unit_cost) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="list-total">Valeur HT reçue : <strong>{{ App\Support\Format::money($receipt->totalCost()) }}</strong></p>
        </section>
        <section class="card">
            <h3 class="card-title">Détails</h3>
            <dl class="details">
                <dt>Fournisseur</dt><dd><a href="{{ route('suppliers.show', $receipt->supplier) }}">{{ $receipt->supplier->name }}</a></dd>
                <dt>Dépôt</dt><dd>{{ $receipt->warehouse->name }}</dd>
                <dt>BL fournisseur</dt><dd>{{ $receipt->delivery_note ?: '—' }}</dd>
                <dt>Saisi par</dt><dd>{{ $receipt->user?->name ?? '—' }}, le {{ App\Support\Format::datetime($receipt->created_at) }}</dd>
                @if ($receipt->notes)<dt>Remarques</dt><dd class="pre-line">{{ $receipt->notes }}</dd>@endif
            </dl>
        </section>
    </div>

    @can('update', $receipt)
        @unless ($receipt->isCancelled())
            <form method="POST" action="{{ route('purchases.receipts.cancel', $receipt) }}" class="danger-zone" data-confirm="Annuler ce bon de réception ? Les quantités seront retirées du stock et la commande redeviendra à recevoir.">
                @csrf
                <button type="submit" class="btn btn-danger-light btn-sm">Annuler le bon (retrait du stock)</button>
            </form>
        @endunless
    @endcan
@endsection
