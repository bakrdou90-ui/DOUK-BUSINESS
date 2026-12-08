@extends('layouts.app')

@section('title', $product->exists ? 'Modifier le produit' : 'Nouveau produit')

@section('content')
    <x-page-header :title="$product->exists ? $product->name : 'Nouveau produit'" :subtitle="$product->exists ? 'Référence '.$product->sku : null" />

    <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="card form">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <h3 class="form-section">Informations générales</h3>
        <div class="form-grid">
            <x-input name="name" label="Désignation" :value="$product->name" required class="span-2" />
            <x-select name="type" label="Type" :options="collect(App\Enums\ProductType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()" :value="$product->type" required data-product-type />
            <x-select name="category_id" label="Catégorie" :options="$categories->all()" :value="$product->category_id" placeholder="— Aucune —"
                      :hint="$categories->isEmpty() ? 'Créez des catégories dans Produits › Catégories.' : null" />
            <x-input name="sku" label="Référence (SKU)" :value="$product->sku" hint="Laisser vide pour une référence automatique." />
            <x-input name="barcode" label="Code-barres" :value="$product->barcode" />
            <x-input name="unit" label="Unité" :value="$product->unit" required list="units" />
            <datalist id="units">
                @foreach (['unité', 'pièce', 'kg', 'g', 'litre', 'mètre', 'carton', 'paquet', 'sac', 'boîte', 'heure', 'jour'] as $unit)<option value="{{ $unit }}">@endforeach
            </datalist>
        </div>

        <h3 class="form-section">Prix ({{ $currentCompany->currency }})</h3>
        <div class="form-grid">
            <x-input name="purchase_price" label="Prix d'achat" :value="$product->purchase_price" inputmode="decimal" />
            <x-input name="sale_price" label="Prix de vente" :value="$product->sale_price" required inputmode="decimal" />
            <x-input name="tax_rate" label="TVA (%)" :value="$product->tax_rate" inputmode="decimal" />
        </div>

        <h3 class="form-section" data-stock-only>Stock</h3>
        <div class="form-grid" data-stock-only>
            <x-checkbox name="track_stock" label="Suivre le stock de ce produit" :checked="$product->track_stock" />
            <x-input name="min_stock" label="Seuil d'alerte" :value="$product->min_stock" inputmode="decimal" hint="Alerte quand le stock total atteint ce niveau." />
            @unless ($product->exists)
                <x-input name="initial_stock" label="Stock initial" inputmode="decimal"
                         :hint="$defaultWarehouse ? 'Entré dans « '.$defaultWarehouse->name.' ».' : null" />
            @endunless
        </div>

        <x-textarea name="description" label="Description" :value="$product->description" />
        <x-checkbox name="is_active" label="Produit actif (visible à la vente)" :checked="$product->is_active" />

        <div class="form-actions">
            <a href="{{ $product->exists ? route('products.show', $product) : route('products.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer</button>
        </div>
    </form>
@endsection
