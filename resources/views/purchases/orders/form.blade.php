@extends('layouts.app')

@php
    $rows = App\Support\DocumentForm::rows($order);
    $decimals = App\Support\DocumentForm::decimals($currentCompany->currency);
    $title = $order->exists ? 'Commande fournisseur '.$order->number : 'Nouvelle commande fournisseur';
@endphp
@section('title', $title)

@section('content')
    <x-page-header :title="$title" :subtitle="$order->exists ? null : 'Les prix proposés sont les derniers prix d\'achat connus.'" />

    @if ($suppliers->isEmpty())
        <div class="alert alert-info">Aucun fournisseur actif. <a href="{{ route('suppliers.create') }}">Créez d'abord un fournisseur</a>.</div>
    @endif

    <form method="POST" action="{{ $order->exists ? route('purchases.orders.update', $order) : route('purchases.orders.store') }}"
          class="form" data-sale-form data-decimals="{{ $decimals }}" data-currency="{{ $currentCompany->currency }}">
        @csrf
        @if ($order->exists) @method('PUT') @endif

        <section class="card">
            <div class="form-grid">
                <div class="field span-2">
                    <label for="supplier_id">Fournisseur <span class="required">*</span></label>
                    <select id="supplier_id" name="supplier_id" required @class(['input', 'is-invalid' => $errors->has('supplier_id')])>
                        <option value="">— Choisir un fournisseur —</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $order->supplier_id) === (string) $supplier->id)>{{ $supplier->name }} ({{ $supplier->code }})</option>
                        @endforeach
                    </select>
                    @error('supplier_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <x-input name="ordered_on" label="Date" type="date" :value="$order->ordered_on?->format('Y-m-d') ?? $order->ordered_on" required />
                <x-input name="expected_on" label="Livraison prévue le" type="date" :value="$order->expected_on?->format('Y-m-d')" />
                <x-select name="warehouse_id" label="Dépôt de réception" :options="$warehouses->all()" :value="$order->warehouse_id" placeholder="— Au choix à la réception —" />
                <x-input name="supplier_reference" label="Référence fournisseur" :value="$order->supplier_reference" hint="Ex. numéro de proforma du fournisseur." />
            </div>
        </section>

        @include('documents._lines_editor', ['rows' => $rows, 'document' => $order, 'priceField' => 'purchase_price'])

        <section class="card">
            <x-textarea name="notes" label="Conditions et remarques (imprimées sur le bon de commande)" :value="$order->notes" />
            <div class="form-actions">
                <a href="{{ $order->exists ? route('purchases.orders.show', $order) : route('purchases.orders.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer le brouillon</button>
            </div>
        </section>
    </form>
@endsection
