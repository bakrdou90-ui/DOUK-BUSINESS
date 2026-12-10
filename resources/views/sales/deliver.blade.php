@extends('layouts.app')

@section('title', 'Livrer la commande '.$sale->number)

@section('content')
    <x-page-header :title="'Livrer la commande '.$sale->number" :subtitle="$sale->customer->name.' · le stock sortira du dépôt choisi'" />

    <form method="POST" action="{{ route('sales.orders.deliver.store', $sale) }}" class="form" data-delivery-form data-stock='@json($stock)'>
        @csrf
        <section class="card">
            <div class="form-grid">
                <x-select name="warehouse_id" label="Dépôt de départ" :options="$warehouses->all()" :value="$defaultWarehouse" required data-delivery-warehouse />
                <x-input name="delivered_on" label="Date de livraison" type="date" :value="$today" required />
                <x-input name="carrier" label="Livreur / transporteur" />
            </div>
        </section>

        <section class="card">
            <h3 class="card-title">Quantités à livrer</h3>
            <p class="text-muted">Par défaut, tout le reste à livrer. Mettez 0 pour une ligne livrée plus tard.</p>
            <div class="table-wrapper">
                <table class="table table-stack">
                    <thead><tr><th>Désignation</th><th class="text-right">Commandé</th><th class="text-right">Déjà livré</th><th class="text-right">Disponible</th><th class="col-num">À livrer</th></tr></thead>
                    <tbody>
                        @foreach ($sale->lines as $line)
                            <tr>
                                <td>{{ $line->description }}</td>
                                <td class="text-right nowrap">{{ App\Support\Format::quantity($line->quantity) }} {{ $line->unit }}</td>
                                <td class="text-right">{{ App\Support\Format::quantity($line->delivered_quantity) }}</td>
                                <td class="text-right nowrap">
                                    @if ($line->product?->track_stock)
                                        <span data-available="{{ $line->product_id }}">—</span>
                                    @else
                                        <span class="text-muted">Non suivi</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($line->remainingQuantity() > 0)
                                        <input type="text" name="quantities[{{ $line->id }}]" inputmode="decimal" aria-label="Quantité à livrer"
                                               value="{{ old('quantities.'.$line->id, App\Support\Format::quantity($line->remainingQuantity())) }}"
                                               @class(['input', 'is-invalid' => $errors->has('quantities.'.$line->id)])>
                                        @error('quantities.'.$line->id)<p class="field-error">{{ $message }}</p>@enderror
                                    @else
                                        <span class="pill pill-success">Livré</span>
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
            <x-textarea name="notes" label="Remarques (imprimées sur le bon)" />
            <div class="form-actions">
                <a href="{{ route('sales.orders.show', $sale) }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Valider la livraison</button>
            </div>
        </section>
    </form>
@endsection
