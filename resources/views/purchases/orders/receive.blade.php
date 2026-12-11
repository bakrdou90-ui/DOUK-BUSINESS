@extends('layouts.app')

@section('title', 'Réceptionner '.$order->number)

@section('content')
    <x-page-header :title="'Réceptionner la commande '.$order->number" :subtitle="$order->supplier->name.' · le stock entrera dans le dépôt choisi au coût de la commande'" />

    <form method="POST" action="{{ route('purchases.orders.receive.store', $order) }}" class="form">
        @csrf
        <section class="card">
            <div class="form-grid">
                <x-select name="warehouse_id" label="Dépôt de réception" :options="$warehouses->all()" :value="$defaultWarehouse" required />
                <x-input name="received_on" label="Date de réception" type="date" :value="$today" required />
                <x-input name="delivery_note" label="N° du bon de livraison fournisseur" />
            </div>
        </section>

        <section class="card">
            <h3 class="card-title">Quantités reçues</h3>
            <p class="text-muted">Par défaut, tout le reste à recevoir. Mettez 0 pour une ligne livrée plus tard.</p>
            <div class="table-wrapper">
                <table class="table table-stack">
                    <thead><tr><th>Désignation</th><th class="text-right">Commandé</th><th class="text-right">Déjà reçu</th><th class="text-right">Coût unitaire</th><th class="col-num">Reçu</th></tr></thead>
                    <tbody>
                        @foreach ($order->lines as $line)
                            <tr>
                                <td>{{ $line->description }}@if ($line->product && ! $line->product->track_stock)<br><small class="text-muted">Non suivi en stock</small>@endif</td>
                                <td class="text-right nowrap">{{ App\Support\Format::quantity($line->quantity) }} {{ $line->unit }}</td>
                                <td class="text-right">{{ App\Support\Format::quantity($line->received_quantity) }}</td>
                                <td class="text-right nowrap">{{ App\Support\Format::money($line->netUnitPrice()) }}</td>
                                <td>
                                    @if ($line->remainingQuantity() > 0)
                                        <input type="text" name="quantities[{{ $line->id }}]" inputmode="decimal" aria-label="Quantité reçue"
                                               value="{{ old('quantities.'.$line->id, App\Support\Format::quantity($line->remainingQuantity())) }}"
                                               @class(['input', 'is-invalid' => $errors->has('quantities.'.$line->id)])>
                                        @error('quantities.'.$line->id)<p class="field-error">{{ $message }}</p>@enderror
                                    @else
                                        <span class="pill pill-success">Reçu</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @error('quantity')<div class="alert alert-danger">{{ $message }}</div>@enderror
        </section>

        <section class="card">
            <x-textarea name="notes" label="Remarques (réserves, colis abîmés…)" />
            <div class="form-actions">
                <a href="{{ route('purchases.orders.show', $order) }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Valider la réception</button>
            </div>
        </section>
    </form>
@endsection
