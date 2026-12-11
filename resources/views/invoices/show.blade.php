@extends('layouts.app')

@php
    $prefix = $invoice->kind->routePrefix();
    $purchase = $invoice->kind->isPurchase();
    $partner = $invoice->partner();
    $title = $invoice->kind->label().' '.$invoice->displayNumber();
@endphp
@section('title', $title)

@section('content')
    <x-page-header :title="$title" :subtitle="$partner?->name.' · '.$invoice->issued_on->format('d/m/Y')">
        <a href="{{ route($prefix.'.print', $invoice) }}" class="btn btn-light" target="_blank" rel="noopener">🖨 Imprimer</a>
        @can('update', $invoice)
            @if ($invoice->isDraft())
                <a href="{{ route($prefix.'.edit', $invoice) }}" class="btn btn-light">Modifier</a>
                <form method="POST" action="{{ route($prefix.'.issue', $invoice) }}" class="inline"
                      data-confirm="Émettre la facture ? Elle recevra son numéro définitif et ne pourra plus être modifiée.">
                    @csrf<button class="btn btn-primary" data-loading-text="Émission…">Émettre la facture</button>
                </form>
            @endif
        @endcan
        @if (in_array($invoice->status, App\Enums\InvoiceStatus::open(), true))
            @can('create', App\Models\Payment::class)
                <a href="{{ route('finance.payments.create', ['kind' => $purchase ? 'supplier_payment' : 'customer_payment', 'partner' => $partner?->id, 'invoice' => $invoice->id]) }}" class="btn btn-primary">
                    {{ $purchase ? '💸 Enregistrer un paiement' : '💰 Encaisser' }}
                </a>
            @endcan
        @endif
    </x-page-header>

    @if ($invoice->isDraft())
        <div class="alert alert-info">Brouillon : vérifiez les lignes puis cliquez sur « Émettre la facture ».@if ($invoice->warehouse && ! $purchase) Le stock sortira du dépôt « {{ $invoice->warehouse->name }} » à l'émission.@endif</div>
    @endif
    @if ($invoice->creditNote)
        <div class="alert alert-danger">Facture annulée par l'avoir <a href="{{ route('invoices.show', $invoice->creditNote) }}">{{ $invoice->creditNote->number }}</a>.</div>
    @elseif ($invoice->status === App\Enums\InvoiceStatus::Cancelled)
        <div class="alert alert-danger">Facture annulée le {{ App\Support\Format::datetime($invoice->cancelled_at) }}.</div>
    @endif
    @if ($invoice->creditedInvoice)
        <div class="alert alert-info">Avoir annulant la facture <a href="{{ route('invoices.show', $invoice->creditedInvoice) }}">{{ $invoice->creditedInvoice->number }}</a>.</div>
    @endif

    <section class="grid grid-4">
        <article class="card stat">
            <span class="stat-label">Statut</span>
            <strong class="stat-value"><span class="pill {{ $invoice->status->pill() }}">{{ $invoice->statusLabel() }}</span></strong>
            <span class="stat-note">@if ($invoice->isOverdue())<span class="stock-low">En retard</span>@else Saisie par {{ $invoice->user?->name ?? '—' }}@endif</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Total TTC</span>
            <strong class="stat-value">{{ App\Support\Format::money($invoice->total) }}</strong>
            <span class="stat-note">dont TVA {{ App\Support\Format::money($invoice->tax_total) }}</span>
        </article>
        <article class="card stat">
            <span class="stat-label">Reste dû</span>
            <strong class="stat-value">{{ in_array($invoice->status, App\Enums\InvoiceStatus::open(), true) ? App\Support\Format::money($invoice->balance()) : '—' }}</strong>
            <span class="stat-note">Échéance : {{ $invoice->due_on?->format('d/m/Y') ?? 'à l\'émission' }}</span>
        </article>
        <article class="card stat">
            <span class="stat-label">{{ $purchase ? 'Fournisseur' : 'Client' }}</span>
            <strong class="stat-value stat-text">
                @if ($partner)<a href="{{ route($purchase ? 'suppliers.show' : 'customers.show', $partner) }}">{{ $partner->name }}</a>@endif
            </strong>
            <span class="stat-note">{{ $partner?->phone ?: $partner?->code }}</span>
        </article>
    </section>

    <section class="card">
        <h3 class="card-title">Lignes</h3>
        @include('sales._lines_readonly', ['sale' => $invoice])
        <dl class="details">
            @if ($invoice->reference)<dt>{{ $purchase ? 'N° fournisseur' : 'Référence' }}</dt><dd>{{ $invoice->reference }}</dd>@endif
            @if ($invoice->sale)<dt>Commande</dt><dd><a href="{{ route('sales.orders.show', $invoice->sale) }}">{{ $invoice->sale->number }}</a></dd>@endif
            @if ($invoice->purchaseOrder)<dt>Commande</dt><dd><a href="{{ route('purchases.orders.show', $invoice->purchaseOrder) }}">{{ $invoice->purchaseOrder->number }}</a></dd>@endif
            @if ($invoice->warehouse)<dt>Dépôt</dt><dd>{{ $invoice->warehouse->name }}{{ $invoice->stock_moved ? ' (stock mis à jour)' : '' }}</dd>@endif
            @if ($invoice->notes)<dt>Remarques</dt><dd class="pre-line">{{ $invoice->notes }}</dd>@endif
        </dl>
    </section>

    @if ($invoice->allocations->isNotEmpty())
        <section class="card">
            <h3 class="card-title">Règlements</h3>
            <table class="table table-stack">
                <thead><tr><th>Opération</th><th>Date</th><th>Compte</th><th class="text-right">Montant imputé</th><th>État</th></tr></thead>
                <tbody>
                    @foreach ($invoice->allocations as $allocation)
                        <tr @class(['cancelled' => $allocation->payment->isCancelled()])>
                            <td>
                                @can('view', $allocation->payment)<a href="{{ route('finance.payments.show', $allocation->payment) }}">{{ $allocation->payment->number }}</a>@else {{ $allocation->payment->number }} @endcan
                            </td>
                            <td>{{ $allocation->payment->paid_on->format('d/m/Y') }}</td>
                            <td>{{ $allocation->payment->account->name }}</td>
                            <td class="text-right">{{ App\Support\Format::money($allocation->amount) }}</td>
                            <td>{{ $allocation->payment->isCancelled() ? 'Annulé' : 'Validé' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @can('update', $invoice)
        <div class="danger-zone">
            @if ($invoice->isDraft())
                <form method="POST" action="{{ route($prefix.'.destroy', $invoice) }}" class="inline" data-confirm="Supprimer ce brouillon ?">
                    @csrf @method('DELETE')<button class="btn btn-danger-light btn-sm">Supprimer le brouillon</button>
                </form>
            @elseif ($invoice->status === App\Enums\InvoiceStatus::Issued && ! $invoice->isCreditNote() && (float) $invoice->amount_paid == 0)
                <form method="POST" action="{{ route($prefix.'.cancel', $invoice) }}" class="inline"
                      data-confirm="{{ $purchase ? 'Annuler cette facture fournisseur ?' : 'Annuler cette facture ? Un avoir du même montant sera émis'.($invoice->stock_moved ? ' et le stock remis en place' : '').'.' }}">
                    @csrf
                    <input type="text" name="reason" class="input input-auto" placeholder="Motif (facultatif)" maxlength="500" aria-label="Motif d'annulation">
                    <button class="btn btn-danger-light btn-sm">{{ $purchase ? 'Annuler la facture' : 'Annuler par un avoir' }}</button>
                </form>
            @endif
        </div>
    @endcan
@endsection
