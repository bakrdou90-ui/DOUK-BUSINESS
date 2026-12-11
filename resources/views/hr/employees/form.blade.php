@extends('layouts.app')

@section('title', $employee->exists ? 'Modifier '.$employee->fullName() : 'Nouvel employé')

@section('content')
    <x-page-header :title="$employee->exists ? 'Modifier '.$employee->fullName() : 'Nouvel employé'" :subtitle="$employee->exists ? 'Matricule '.$employee->code : 'Le matricule est attribué automatiquement.'" />

    <form method="POST" action="{{ $employee->exists ? route('hr.employees.update', $employee) : route('hr.employees.store') }}" class="form card">
        @csrf
        @if ($employee->exists) @method('PUT') @endif
        <h3 class="card-title">Identité</h3>
        <div class="form-grid">
            <x-input name="first_name" label="Prénom" :value="$employee->first_name" required />
            <x-input name="last_name" label="Nom" :value="$employee->last_name" required />
            <x-input name="birth_date" label="Date de naissance" type="date" :value="$employee->birth_date?->format('Y-m-d')" />
            <x-input name="id_number" label="N° de pièce d'identité (CNI)" :value="$employee->id_number" />
            <x-input name="phone" label="Téléphone" :value="$employee->phone" />
            <x-input name="email" label="E-mail" type="email" :value="$employee->email" />
            <x-input name="address" label="Adresse" :value="$employee->address" />
        </div>

        <h3 class="card-title">Contrat et rémunération</h3>
        <div class="form-grid">
            <x-input name="job_title" label="Poste" :value="$employee->job_title" />
            <x-input name="department" label="Service" :value="$employee->department" />
            <x-select name="contract_type" label="Type de contrat" :options="$contracts" :value="$employee->contract_type" required />
            <x-input name="hired_on" label="Date d'embauche" type="date" :value="$employee->hired_on?->format('Y-m-d') ?? $employee->hired_on" />
            <x-input name="left_on" label="Date de sortie" type="date" :value="$employee->left_on?->format('Y-m-d')" />
            <x-input name="base_salary" label="Salaire de base mensuel" :value="App\Support\Format::quantity($employee->base_salary ?? 0)" inputmode="decimal" required />
            <x-input name="leave_days_per_month" label="Congés acquis par mois (jours)" :value="App\Support\Format::quantity($employee->leave_days_per_month ?? 2)" inputmode="decimal" required hint="2 jours ouvrables par mois en général (24 jours/an)." />
            <x-input name="social_security_number" label="N° IPRES / sécurité sociale" :value="$employee->social_security_number" />
            <x-input name="bank_account" label="Compte bancaire / mobile money" :value="$employee->bank_account" />
        </div>
        <x-textarea name="notes" label="Remarques" :value="$employee->notes" />
        <x-checkbox name="is_active" label="Employé actif (inclus dans la paie)" :checked="$employee->is_active ?? true" />

        <div class="form-actions">
            <a href="{{ $employee->exists ? route('hr.employees.show', $employee) : route('hr.employees.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
    </form>
@endsection
