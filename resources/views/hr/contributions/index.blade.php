@extends('layouts.app')

@section('title', 'Paramètres de paie')

@section('content')
    <x-page-header title="Paramètres de paie" subtitle="Cotisations sociales et retenues appliquées aux nouveaux bulletins. Valeurs proposées pour le Sénégal : vérifiez-les avec votre cabinet." />

    @include('hr._tabs')

    <form method="POST" action="{{ route('hr.contributions.update') }}" class="card form">
        @csrf @method('PUT')
        <div class="table-wrapper">
            <table class="table">
                <thead><tr><th>Rubrique</th><th>Nature</th><th>Taux salarial (%)</th><th>Taux patronal (%)</th><th>Plafond mensuel</th><th>Active</th></tr></thead>
                <tbody>
                    @foreach ($contributions as $c)
                        <tr>
                            <td><input type="text" name="contributions[{{ $c->id }}][name]" value="{{ old("contributions.{$c->id}.name", $c->name) }}" class="input" required maxlength="255" aria-label="Rubrique"></td>
                            <td>
                                <select name="contributions[{{ $c->id }}][kind]" class="input" aria-label="Nature">
                                    <option value="social" @selected($c->kind === 'social')>Cotisation sociale</option>
                                    <option value="tax" @selected($c->kind === 'tax')>Impôt / taxe</option>
                                </select>
                            </td>
                            <td><input type="text" name="contributions[{{ $c->id }}][employee_rate]" value="{{ App\Support\Format::quantity($c->employee_rate) }}" class="input text-right" inputmode="decimal" aria-label="Taux salarial"></td>
                            <td><input type="text" name="contributions[{{ $c->id }}][employer_rate]" value="{{ App\Support\Format::quantity($c->employer_rate) }}" class="input text-right" inputmode="decimal" aria-label="Taux patronal"></td>
                            <td><input type="text" name="contributions[{{ $c->id }}][ceiling]" value="{{ $c->ceiling !== null ? App\Support\Format::quantity($c->ceiling) : '' }}" class="input text-right" inputmode="decimal" placeholder="Aucun" aria-label="Plafond"></td>
                            <td>
                                <input type="hidden" name="contributions[{{ $c->id }}][is_active]" value="0">
                                <input type="checkbox" name="contributions[{{ $c->id }}][is_active]" value="1" @checked($c->is_active) aria-label="Active">
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td><input type="text" name="new[name]" class="input" placeholder="Nouvelle rubrique…" maxlength="255" aria-label="Nouvelle rubrique"></td>
                        <td>
                            <select name="new[kind]" class="input" aria-label="Nature de la nouvelle rubrique">
                                <option value="social">Cotisation sociale</option>
                                <option value="tax">Impôt / taxe</option>
                            </select>
                        </td>
                        <td><input type="text" name="new[employee_rate]" class="input text-right" inputmode="decimal" aria-label="Taux salarial de la nouvelle rubrique"></td>
                        <td><input type="text" name="new[employer_rate]" class="input text-right" inputmode="decimal" aria-label="Taux patronal de la nouvelle rubrique"></td>
                        <td><input type="text" name="new[ceiling]" class="input text-right" inputmode="decimal" placeholder="Aucun" aria-label="Plafond de la nouvelle rubrique"></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
        @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <p class="field-hint">Impôt sur le revenu : saisissez un taux moyen de retenue, ou ajustez l'impôt via « avances et retenues » sur chaque bulletin.</p>
        @can('create', App\Models\PayrollContribution::class)
            <div class="form-actions"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        @endcan
    </form>
@endsection
