@extends('layouts.app')

@php
    $isQuote = $type === App\Enums\SaleType::Quote;
    $docLabel = $isQuote ? 'devis' : 'commande';
    $rows = App\Support\DocumentForm::rows($sale);
    $decimals = App\Support\DocumentForm::decimals($currentCompany->currency);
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

        @include('documents._lines_editor', ['rows' => $rows, 'document' => $sale, 'priceField' => 'sale_price'])

        <section class="card">
            <x-textarea name="notes" label="Conditions et remarques (imprimées sur le document)" :value="$sale->notes" />
            <div class="form-actions">
                <a href="{{ $sale->exists ? route('sales.'.$type->slug().'.show', $sale) : route('sales.'.$type->slug().'.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer le brouillon</button>
            </div>
        </section>
    </form>
@endsection
