@extends('layouts.app')

@php($isQuote = $sale->isQuote())
@php($S = App\Enums\SaleStatus::class)
@php($base = 'sales.'.$type->slug())
@php($activeInvoice = $sale->isOrder() ? $sale->invoices->firstWhere(fn ($i) => $i->status !== App\Enums\InvoiceStatus::Cancelled) : null)
@section('title', $type->label().' '.$sale->number)

@section('content')
    <x-page-header :title="$type->label().' '.$sale->number" :subtitle="$sale->customer->name.' · '.$sale->issued_on->format('d/m/Y')">
        <a href="{{ route($base.'.print', $sale) }}" class="btn btn-light" target="_blank" rel="noopener">🖨 Imprimer</a>
        @can('update', $sale)
            @if ($sale->isEditable())
                <a href="{{ route($base.'.edit', $sale) }}" class="btn btn-light">Modifier</a>
            @endif
            @if ($isQuote)
                @if ($sale->status === $S::Draft)
                    <form method="POST" action="{{ route('sales.quotes.send', $sale) }}" class="inline">@csrf<button class="btn btn-light">Marquer envoyé</button></form>
                @endif
                @if (in_array($sale->status, [$S::Draft, $S::Sent], true))
                    <form method="POST" action="{{ route('sales.quotes.accept', $sale) }}" class="inline">@csrf<button class="btn btn-light">Accepté</button></form>
                    <form method="POST" action="{{ route('sales.quotes.refuse', $sale) }}" class="inline" data-confirm="Marquer ce devis comme refusé par le client ?">@csrf<button class="btn btn-light">Refusé</button></form>
                @endif
                @if (in_array($sale->status, [$S::Draft, $S::Sent, $S::Accepted], true))
                    <form method="POST" action="{{ route('sales.quotes.convert', $sale) }}" class="inline" data-confirm="Créer une commande client à partir de ce devis ?">@csrf<button class="btn btn-primary" data-loading-text="Transformation…">Transformer en commande</button></form>
                @endif
            @else
                @if ($sale->status === $S::Draft)
                    <form method="POST" action="{{ route('sales.orders.confirm', $sale) }}" class="inline" data-confirm="Confirmer la commande ? Elle ne pourra plus être modifiée.">@csrf<button class="btn btn-primary">Confirmer la commande</button></form>
                @endif
                @if ($sale->canBeDelivered())
                    @can('create', App\Models\Delivery::class)
                        <a href="{{ route('sales.orders.deliver', $sale) }}" class="btn btn-primary">🚚 Livrer</a>
                    @endcan
                @endif
                @if (in_array($sale->status, [$S::Confirmed, $S::PartiallyDelivered, $S::Delivered], true) && ! $activeInvoice)
                    @can('create', [App\Models\Invoice::class, App\Enums\InvoiceKind::Customer])
                        <form method="POST" action="{{ route('sales.orders.invoice', $sale) }}" class="inline">@csrf<button class="btn btn-light">💶 Facturer</button></form>
                    @endcan
                @endif
            @endif
        @endcan
    </x-page-header>

    <section class="grid grid-4">
        <article class="card stat">
            <span class="stat-label">Statut</span>
            <strong class="stat-value"><span class="pill {{ $sale->status->pill() }}">{{ $sale->status->label() }}</span></strong>
            <span class="stat-note">@if ($sale->isExpired())<span class="stock-low">Devis expiré</span>@else Créé par {{ $sale->user?->name ?? '—' }}@endif</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Total TTC</span>
            <strong class="stat-value">{{ App\Support\Format::money($sale->total) }}</strong>
            <span class="stat-note">dont TVA {{ App\Support\Format::money($sale->tax_total) }}</span>
        </article>
        <article class="card stat">
            <span class="stat-label">{{ $isQuote ? 'Valable jusqu\'au' : 'Livraison prévue' }}</span>
            <strong class="stat-value">{{ $sale->due_on?->format('d/m/Y') ?? '—' }}</strong>
            <span class="stat-note">Dépôt : {{ $sale->warehouse?->name ?? 'au choix' }}</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Client</span>
            <strong class="stat-value stat-text"><a href="{{ route('customers.show', $sale->customer) }}">{{ $sale->customer->name }}</a></strong>
            <span class="stat-note">{{ $sale->customer->phone ?: $sale->customer->code }}</span>
        </article>
    </section>

    @if ($activeInvoice)
        <div class="alert alert-info">Facturée : <a href="{{ route('invoices.show', $activeInvoice) }}">{{ $activeInvoice->displayNumber() }}</a> ({{ $activeInvoice->statusLabel() }}).</div>
    @endif

    @if ($sale->quote || $sale->order)
        <div class="alert alert-info">
            @if ($sale->quote)Issue du devis <a href="{{ route('sales.quotes.show', $sale->quote) }}">{{ $sale->quote->number }}</a>.@endif
            @if ($sale->order)Transformé en commande <a href="{{ route('sales.orders.show', $sale->order) }}">{{ $sale->order->number }}</a>.@endif
        </div>
    @endif

    <section class="card">
        <h3 class="card-title">Lignes</h3>
        @include('sales._lines_readonly', ['sale' => $sale, 'showDelivered' => ! $isQuote && $sale->status !== $S::Draft])
        @if ($sale->customer_reference || $sale->notes)
            <dl class="details">
                @if ($sale->customer_reference)<dt>Référence client</dt><dd>{{ $sale->customer_reference }}</dd>@endif
                @if ($sale->notes)<dt>Remarques</dt><dd class="pre-line">{{ $sale->notes }}</dd>@endif
            </dl>
        @endif
    </section>

    @unless ($isQuote)
        <section class="card">
            <h3 class="card-title">Livraisons</h3>
            <table class="table table-stack">
                <thead><tr><th>Bon</th><th>Date</th><th>Dépôt</th><th>État</th></tr></thead>
                <tbody>
                    @forelse ($sale->deliveries as $delivery)
                        <tr>
                            <td><a href="{{ route('sales.deliveries.show', $delivery) }}"><strong>{{ $delivery->number }}</strong></a></td>
                            <td>{{ $delivery->delivered_on->format('d/m/Y') }}</td>
                            <td>{{ $delivery->warehouse->name }}</td>
                            <td>@if ($delivery->isCancelled())<span class="pill pill-danger">Annulé</span>@else<span class="pill pill-success">Validé</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Aucune livraison pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endunless

    @can('update', $sale)
        <div class="danger-zone">
            @can('create', App\Models\Sale::class)
                <form method="POST" action="{{ route($base.'.duplicate', $sale) }}" class="inline">@csrf<button class="btn btn-light btn-sm">Dupliquer</button></form>
            @endcan
            @if (($isQuote && in_array($sale->status, [$S::Draft, $S::Sent, $S::Accepted, $S::Refused], true)) || (! $isQuote && in_array($sale->status, [$S::Draft, $S::Confirmed], true)))
                <form method="POST" action="{{ route($base.'.cancel', $sale) }}" class="inline" data-confirm="Annuler ce document ? Il restera consultable mais ne pourra plus être utilisé.">
                    @csrf<button class="btn btn-danger-light btn-sm">Annuler {{ $isQuote ? 'le devis' : 'la commande' }}</button>
                </form>
            @endif
        </div>
    @endcan
@endsection
