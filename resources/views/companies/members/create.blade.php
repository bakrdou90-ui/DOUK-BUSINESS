@extends('layouts.app')

@section('title', 'Ajouter un membre')

@section('content')
    <x-page-header title="Ajouter un membre" subtitle="Si l'adresse e-mail n'a pas encore de compte, il sera créé et la personne recevra un lien pour choisir son mot de passe." />

    <form method="POST" action="{{ route('members.store') }}" class="card form form-narrow">
        @csrf
        <x-input name="email" type="email" label="Adresse e-mail" required />
        <x-input name="name" label="Nom complet" hint="Obligatoire uniquement pour un nouveau compte." />
        <x-select name="role" label="Rôle" :options="collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" value="seller" required />

        <div class="form-actions">
            <a href="{{ route('members.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Ajout…">Ajouter</button>
        </div>
    </form>
@endsection
