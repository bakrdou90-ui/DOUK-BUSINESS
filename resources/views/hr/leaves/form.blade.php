@extends('layouts.app')

@section('title', 'Demande de congé')

@section('content')
    <x-page-header title="Demande de congé ou d'absence" subtitle="Le nombre de jours ouvrables (lundi à samedi) est calculé automatiquement si vous le laissez vide." />

    <form method="POST" action="{{ route('hr.leaves.store') }}" class="form card">
        @csrf
        <div class="form-grid">
            <x-select name="employee_id" label="Employé" :options="$employees" :value="$employeeId" placeholder="— Choisir —" required />
            <x-select name="type" label="Type" :options="$types" value="paid" required />
            <x-input name="starts_on" label="Premier jour" type="date" :value="$today" required />
            <x-input name="ends_on" label="Dernier jour" type="date" :value="$today" required />
            <x-input name="days" label="Nombre de jours (facultatif)" inputmode="decimal" hint="Ex. 0,5 pour une demi-journée." />
        </div>
        <x-textarea name="reason" label="Motif" />
        <div class="form-actions">
            <a href="{{ route('hr.leaves.index') }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer la demande</button>
        </div>
    </form>
@endsection
