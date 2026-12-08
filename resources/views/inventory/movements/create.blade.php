@extends('layouts.app')

@section('title', 'Mouvement de stock')

@section('content')
    <x-page-header title="Nouveau mouvement de stock" subtitle="Entrée (réception), sortie (perte, consommation) ou inventaire (quantité réellement comptée)." />

    <form method="POST" action="{{ route('stock.movements.store') }}" class="card form form-narrow">
        @csrf
        <x-select name="product_id" label="Produit" :options="$products->mapWithKeys(fn ($p) => [$p->id => $p->sku.' — '.$p->name.' ('.$p->unit.')'])->all()" :value="$selectedProduct" placeholder="— Choisir —" required />
        <x-select name="warehouse_id" label="Dépôt" :options="$warehouses->all()" :value="$warehouses->keys()->first()" required />
        <x-select name="type" label="Type de mouvement" :options="collect(App\Enums\StockMovementType::manual())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()" :value="$selectedType" required />
        <x-input name="quantity" label="Quantité" required inputmode="decimal" hint="Pour un inventaire : saisir la quantité réellement comptée dans le dépôt." />
        <x-input name="unit_cost" label="Coût unitaire (facultatif)" inputmode="decimal" />
        <x-input name="reference" label="Référence (bon, facture…)" />
        <x-input name="note" label="Motif / note" />
        <div class="form-actions">
            <a href="{{ url()->previous() }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer</button>
        </div>
    </form>
@endsection
