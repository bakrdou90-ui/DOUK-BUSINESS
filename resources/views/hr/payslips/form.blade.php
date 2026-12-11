@extends('layouts.app')

@section('title', 'Modifier le bulletin')

@section('content')
    <x-page-header :title="'Bulletin '.$payslip->periodLabel().' — '.$payslip->employee->fullName()" subtitle="Les cotisations sont recalculées à l'enregistrement selon les paramètres de paie." />

    <form method="POST" action="{{ route('hr.payslips.update', $payslip) }}" class="form card">
        @csrf @method('PUT')
        <div class="form-grid">
            <x-input name="base_salary" label="Salaire de base" :value="App\Support\Format::quantity($payslip->base_salary)" inputmode="decimal" required />
            <x-input name="overtime" label="Heures supplémentaires (montant)" :value="App\Support\Format::quantity($payslip->overtime)" inputmode="decimal" />
            <x-input name="bonuses" label="Primes (soumises)" :value="App\Support\Format::quantity($payslip->bonuses)" inputmode="decimal" />
            <x-input name="allowances" label="Indemnités non soumises" :value="App\Support\Format::quantity($payslip->allowances)" inputmode="decimal" hint="Transport, panier… (ajoutées au net)." />
            <x-input name="advances" label="Avances et retenues" :value="App\Support\Format::quantity($payslip->advances)" inputmode="decimal" hint="Déduites du net." />
        </div>
        <x-textarea name="notes" label="Remarques" :value="$payslip->notes" />
        <div class="form-actions">
            <a href="{{ route('hr.payslips.show', $payslip) }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary">Recalculer et enregistrer</button>
        </div>
    </form>
@endsection
