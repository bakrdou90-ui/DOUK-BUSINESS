@extends('layouts.app')

@section('title', 'Importer des produits')

@section('content')
    <x-page-header title="Importer des produits" subtitle="Depuis un fichier Excel enregistré au format CSV." />

    @if (session('import_errors'))
        <section class="card card-danger">
            <h3 class="card-title">Lignes à corriger</h3>
            <ul class="error-list">
                @foreach (session('import_errors') as $line => $messages)
                    <li><strong>Ligne {{ $line }}</strong> : {{ implode(' ', $messages) }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid grid-sidebar">
        <form method="POST" action="{{ route('products.import.store') }}" enctype="multipart/form-data" class="card form">
            @csrf
            <h3 class="card-title">1. Préparez votre fichier</h3>
            <p>Téléchargez le modèle, remplissez une ligne par produit dans Excel, puis enregistrez au format <strong>CSV</strong>.</p>
            <p><a href="{{ route('products.import.template') }}" class="btn btn-light">⬇ Télécharger le modèle</a></p>

            <h3 class="card-title">2. Envoyez-le</h3>
            <div class="field">
                <label for="file">Fichier CSV <span class="required">*</span></label>
                <input id="file" type="file" name="file" accept=".csv,text/csv" required @class(['input', 'is-invalid' => $errors->has('file')])>
                @error('file')<p class="field-error">{{ $message }}</p>@enderror
                <p class="field-hint">2 Mo et 5 000 lignes maximum.</p>
            </div>
            <div class="form-actions">
                <a href="{{ route('products.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" data-loading-text="Import en cours…">Importer</button>
            </div>
        </form>

        <section class="card">
            <h3 class="card-title">Règles de l'import</h3>
            <ul class="plain-list">
                <li>Seule la colonne <strong>Désignation</strong> est obligatoire.</li>
                <li>Une <strong>Référence</strong> déjà connue met le produit à jour ; sinon il est créé (référence automatique si vide).</li>
                <li>Les catégories absentes sont créées automatiquement.</li>
                <li>Le <strong>Stock initial</strong> n'est appliqué qu'aux nouveaux produits, dans le dépôt par défaut.</li>
                <li>Type : « Produit » ou « Service ». Nombres acceptés : 12 500 ou 12500,50.</li>
                <li><strong>Tout ou rien</strong> : si une ligne contient une erreur, rien n'est importé.</li>
            </ul>
            <p class="field-hint">Colonnes : {{ implode(' · ', $columns) }}</p>
        </section>
    </div>
@endsection
