@extends('layouts.app')

@section('title', 'Transfert de stock')

@section('content')
    <x-page-header title="Transfert entre dépôts" />

    @if ($warehouses->count() < 2)
        <div class="alert alert-info">Il faut au moins deux dépôts actifs pour faire un transfert. <a href="{{ route('warehouses.create') }}">Créer un dépôt</a></div>
    @endif

    <form method="POST" action="{{ route('stock.transfer.store') }}" class="card form form-narrow">
        @csrf
        <x-select name="product_id" label="Produit" :options="$products->mapWithKeys(fn ($p) => [$p->id => $p->sku.' — '.$p->name.' ('.$p->unit.')'])->all()" :value="$selectedProduct" placeholder="— Choisir —" required />
        <x-select name="from_warehouse_id" label="Depuis le dépôt" :options="$warehouses->all()" required />
        <x-select name="to_warehouse_id" label="Vers le dépôt" :options="$warehouses->all()" :value="$warehouses->keys()->get(1)" required />
        <x-input name="quantity" label="Quantité" required inputmode="decimal" />
        <x-input name="note" label="Note" />
        <div class="form-actions">
            <a href="{{ url()->previous() }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Transfert…">Transférer</button>
        </div>
    </form>
@endsection
