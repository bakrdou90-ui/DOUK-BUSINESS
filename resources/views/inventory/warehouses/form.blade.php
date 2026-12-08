@extends('layouts.app')

@section('title', $warehouse->exists ? 'Modifier le dépôt' : 'Nouveau dépôt')

@section('content')
    <x-page-header :title="$warehouse->exists ? $warehouse->name : 'Nouveau dépôt'" />

    <form method="POST" action="{{ $warehouse->exists ? route('warehouses.update', $warehouse) : route('warehouses.store') }}" class="card form form-narrow">
        @csrf
        @if ($warehouse->exists) @method('PUT') @endif
        <x-input name="name" label="Nom" :value="$warehouse->name" required />
        <x-input name="code" label="Code court" :value="$warehouse->code" required maxlength="20" hint="Ex. : PRINC, MAG2, DAKAR." />
        <x-input name="address" label="Adresse" :value="$warehouse->address" />
        <x-checkbox name="is_default" label="Dépôt par défaut" :checked="$warehouse->is_default" />
        <x-checkbox name="is_active" label="Dépôt actif" :checked="$warehouse->is_active" />
        <div class="form-actions">
            <a href="{{ route('warehouses.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
    </form>
@endsection
