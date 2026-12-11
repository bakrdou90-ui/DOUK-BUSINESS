@extends('layouts.app')

@php
    $S = App\Enums\PurchaseStatus::class;
    $activeInvoice = $order->invoices->firstWhere(fn ($i) => $i->status !== App\Enums\InvoiceStatus::Cancelled);
@endphp
@section('title', 'Commande fournisseur '.$order->number)

@section('content')
    <x-page-header :title="'Commande fournisseur '.$order->number" :subtitle="$order->supplier->name.' · '.$order->ordered_on->format('d/m/Y')">
        <a href="{{ route('purchases.orders.print', $order) }}" class="btn btn-light" target="_blank" rel="noopener">🖨 Imprimer</a>
        @can('update', $order)
            @if ($order->isEditable())
                <a href="{{ route('purchases.orders.edit', $order) }}" class="btn btn-light">Modifier</a>
                <form method="POST" action="{{ route('purchases.orders.confirm', $order) }}" class="inline" data-confirm="Confirmer la commande ? Elle ne pourra plus être modifiée.">@csrf<button class="btn btn-primary">Confirmer la commande</button></form>
            @endif
            @if ($order->canBeReceived())
                @can('create', App\Models\Receipt::class)
                    <a href="{{ route('purchases.orders.receive', $order) }}" class="btn btn-primary">📥 Réceptionner</a>
                @endcan
            @endif
            @if (! $activeInvoice && ! in_array($order->status, [$S::Draft, $S::Cancelled], true))
                @can('create', [App\Models\Invoice::class, App\Enums\InvoiceKind::Supplier])
                    <form method="POST" action="{{ route('purchases.orders.invoice', $order) }}" class="inline">@csrf<button class="btn btn-light">Saisir la facture</button></form>
                @endcan
            @endif
        @endcan
    </x-page-header>

    <section class="grid grid-4">
        <article class="card stat">
            <span class="stat-label">Statut</span>
            <strong class="stat-value"><span class="pill {{ $order->status->pill() }}">{{ $order->status->label() }}</span></strong>
            <span class="stat-note">Créée par {{ $order->user?->name ?? '—' }}</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Total TTC</span>
            <strong class="stat-value">{{ App\Support\Format::money($order->total) }}</strong>
            <span class="stat-note">dont TVA {{ App\Support\Format::money($order->tax_total) }}</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Livraison prévue</span>
            <strong class="stat-value">{{ $order->expected_on?->format('d/m/Y') ?? '—' }}</strong>
            <span class="stat-note">Dépôt : {{ $order->warehouse?->name ?? 'au choix' }}</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Fournisseur</span>
            <strong class="stat-value stat-text"><a href="{{ route('suppliers.show', $order->supplier) }}">{{ $order->supplier->name }}</a></strong>
            <span class="stat-note">{{ $order->supplier->phone ?: $order->supplier->code }}</span>
        </article>
    </section>

    @if ($activeInvoice)
        <div class="alert alert-info">Facture fournisseur : <a href="{{ route('supplier-invoices.show', $activeInvoice) }}">{{ $activeInvoice->reference ?: $activeInvoice->displayNumber() }}</a> ({{ $activeInvoice->statusLabel() }}).</div>
    @endif

    <section class="card">
        <h3 class="card-title">Lignes</h3>
        @include('sales._lines_readonly', ['sale' => $order, 'showDelivered' => $order->status !== $S::Draft, 'progressLabel' => 'Reçu', 'progressField' => 'received_quantity'])
        @if ($order->supplier_reference || $order->notes)
            <dl class="details">
                @if ($order->supplier_reference)<dt>Référence fournisseur</dt><dd>{{ $order->supplier_reference }}</dd>@endif
                @if ($order->notes)<dt>Remarques</dt><dd class="pre-line">{{ $order->notes }}</dd>@endif
            </dl>
        @endif
    </section>

    <section class="card">
        <h3 class="card-title">Réceptions</h3>
        <table class="table table-stack">
            <thead><tr><th>Bon</th><th>Date</th><th>Dépôt</th><th>BL fournisseur</th><th>État</th></tr></thead>
            <tbody>
                @forelse ($order->receipts as $receipt)
                    <tr>
                        <td><a href="{{ route('purchases.receipts.show', $receipt) }}"><strong>{{ $receipt->number }}</strong></a></td>
                        <td>{{ $receipt->received_on->format('d/m/Y') }}</td>
                        <td>{{ $receipt->warehouse->name }}</td>
                        <td>{{ $receipt->delivery_note ?: '—' }}</td>
                        <td>@if ($receipt->isCancelled())<span class="pill pill-danger">Annulé</span>@else<span class="pill pill-success">Validé</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Aucune réception pour le moment.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @can('update', $order)
        <div class="danger-zone">
            @can('create', App\Models\PurchaseOrder::class)
                <form method="POST" action="{{ route('purchases.orders.duplicate', $order) }}" class="inline">@csrf<button class="btn btn-light btn-sm">Dupliquer</button></form>
            @endcan
            @if (in_array($order->status, [$S::Draft, $S::Confirmed], true))
                <form method="POST" action="{{ route('purchases.orders.cancel', $order) }}" class="inline" data-confirm="Annuler cette commande fournisseur ?">
                    @csrf<button class="btn btn-danger-light btn-sm">Annuler la commande</button>
                </form>
            @endif
        </div>
    @endcan
@endsection
