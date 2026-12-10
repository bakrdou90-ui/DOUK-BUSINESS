@extends('layouts.app')

@php
    $isQuote = $type === App\Enums\SaleType::Quote;
    $docLabel = $isQuote ? 'devis' : 'commande';
    $rows = old('lines', $sale->exists
        ? $sale->lines->map(fn ($l) => $l->only(['product_id', 'description', 'unit', 'quantity', 'unit_price', 'discount_rate', 'tax_rate']))->all()
        : []);
    $rows = array_values($rows) ?: [[]];
    $decimals = in_array($currentCompany->currency, ['XOF', 'XAF', 'GNF'], true) ? 0 : 2;
@endphp
@section('title', $sale->exists ? 'Modifier '.$sale->number : ($isQuote ? 'Nouveau devis' : 'Nouvelle commande'))

@section('content')
    <x-page-header :title="$sale->exists ? ucfirst($docLabel).' '.$sale->number : ($isQuote ? 'Nouveau devis' : 'Nouvelle commande')"
                   :subtitle="$sale->exists ? null : 'Le numéro est attribué à l\'enregistrement.'" />

    @if ($customers->isEmpty())
        <div class="alert alert-info">Aucun client actif. <a href="{{ route('customers.create') }}">Créez d'abord un client</a>.</div>
    @endif

    <form method="POST" action="{{ $sale->exists ? route('sales.'.$type->slug().'.update', $sale) : route('sales.'.$type->slug().'.store') }}"
          class="form" data-sale-form data-decimals="{{ $decimals }}" data-currency="{{ $currentCompany->currency }}">
        @csrf
        @if ($sale->exists) @method('PUT') @endif

        <section class="card">
            <div class="form-grid">
                <div class="field span-2">
                    <label for="customer_id">Client <span class="required">*</span></label>
                    <select id="customer_id" name="customer_id" required @class(['input', 'is-invalid' => $errors->has('customer_id')])>
                        <option value="">— Choisir un client —</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('customer_id', $sale->customer_id) === (string) $customer->id)>{{ $customer->name }} ({{ $customer->code }})</option>
                        @endforeach
                    </select>
                    <p class="field-hint"><a href="{{ route('customers.create') }}" target="_blank" rel="noopener">+ Nouveau client</a> (s'ouvre dans un nouvel onglet ; rechargez ensuite cette page)</p>
                    @error('customer_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <x-input name="issued_on" label="Date" type="date" :value="$sale->issued_on?->format('Y-m-d') ?? $sale->issued_on" required />
                <x-input name="due_on" :label="$isQuote ? 'Valable jusqu\'au' : 'Livraison prévue le'" type="date" :value="$sale->due_on?->format('Y-m-d') ?? $sale->due_on" />
                <x-select name="warehouse_id" label="Dépôt de livraison" :options="$warehouses->all()" :value="$sale->warehouse_id" placeholder="— Au choix lors de la livraison —" />
                <x-input name="customer_reference" label="Référence du client" :value="$sale->customer_reference" hint="Ex. numéro de bon de commande du client." />
            </div>
        </section>

        <section class="card">
            <h3 class="card-title">Lignes</h3>
            @error('lines')<div class="alert alert-danger">{{ $message }}</div>@enderror

            <div class="table-wrapper">
                <table class="table lines-table" data-lines>
                    <thead>
                        <tr>
                            <th class="col-product">Produit</th>
                            <th>Désignation</th>
                            <th class="col-num">Quantité</th>
                            <th class="col-unit">Unité</th>
                            <th class="col-num">Prix unit. HT</th>
                            <th class="col-small">Remise %</th>
                            <th class="col-small">TVA %</th>
                            <th class="col-num text-right">Total HT</th>
                            <th><span class="sr-only">Supprimer</span></th>
                        </tr>
                    </thead>
                    <tbody data-lines-body>
                        @foreach ($rows as $i => $row)
                            @include('sales._line', ['i' => $i, 'row' => $row])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <template data-line-template>
                @include('sales._line', ['i' => '__INDEX__', 'row' => []])
            </template>
            <button type="button" class="btn btn-light btn-sm" data-add-line>+ Ajouter une ligne</button>

            <dl class="totals">
                <dt>Total HT</dt><dd data-total="subtotal">{{ App\Support\Format::money($sale->subtotal ?? 0) }}</dd>
                <dt>TVA</dt><dd data-total="tax">{{ App\Support\Format::money($sale->tax_total ?? 0) }}</dd>
                <dt class="grand">Total TTC</dt><dd class="grand" data-total="total">{{ App\Support\Format::money($sale->total ?? 0) }}</dd>
            </dl>
        </section>

        <section class="card">
            <x-textarea name="notes" label="Conditions et remarques (imprimées sur le document)" :value="$sale->notes" />
            <div class="form-actions">
                <a href="{{ $sale->exists ? route('sales.'.$type->slug().'.show', $sale) : route('sales.'.$type->slug().'.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer le brouillon</button>
            </div>
        </section>
    </form>
@endsection
