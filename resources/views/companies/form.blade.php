@extends('layouts.app')

@section('title', $company->exists ? 'Modifier l\'entreprise' : 'Nouvelle entreprise')

@section('content')
    <x-page-header :title="$company->exists ? $company->name : 'Nouvelle entreprise'" />

    <form method="POST" action="{{ $company->exists ? route('companies.update', $company) : route('companies.store') }}" class="card form">
        @csrf
        @if ($company->exists) @method('PUT') @endif

        <h3 class="form-section">Identité</h3>
        <div class="form-grid">
            <x-input name="name" label="Nom commercial" :value="$company->name" required maxlength="150" />
            <x-input name="legal_name" label="Raison sociale" :value="$company->legal_name" />
            <x-input name="tax_id" label="Numéro fiscal (NIF)" :value="$company->tax_id" />
            <x-input name="registration_number" label="Registre du commerce (RCCM)" :value="$company->registration_number" />
        </div>

        <h3 class="form-section">Coordonnées</h3>
        <div class="form-grid">
            <x-input name="email" type="email" label="E-mail" :value="$company->email" />
            <x-input name="phone" label="Téléphone" :value="$company->phone" />
            <x-input name="address" label="Adresse" :value="$company->address" />
            <x-input name="city" label="Ville" :value="$company->city" />
            <x-input name="country" label="Pays (code ISO, ex. SN, CI, MA, FR)" :value="$company->country" maxlength="2" />
            <x-select name="timezone" label="Fuseau horaire" :options="config('douk.timezones')" :value="$company->timezone ?? config('douk.default_timezone')" required />
            <x-select name="currency" label="Devise principale" :options="collect(config('douk.currencies'))->mapWithKeys(fn ($l, $c) => [$c => $c.' — '.$l])->all()" :value="$company->currency" required />
        </div>

        @if (auth()->user()->isSuperAdmin())
            <h3 class="form-section">Administration</h3>
            <div class="form-grid">
                <x-input name="owner_email" type="email" label="E-mail du propriétaire (compte existant)" hint="Facultatif. Le compte sera ajouté comme propriétaire de l'entreprise." />
                <x-checkbox name="is_active" label="Entreprise active" :checked="$company->is_active ?? true" hint="Une entreprise désactivée n'est plus accessible, mais ses données sont conservées." />
            </div>
        @endif

        <div class="form-actions">
            <a href="{{ route('companies.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer</button>
        </div>
    </form>
@endsection
