@extends('layouts.app')

@section('title', 'Personnel')

@section('content')
    <x-page-header title="Personnel" subtitle="Fiches des employés, contrats et salaires.">
        <a href="{{ route('hr.employees.export', request()->query()) }}" class="btn btn-light">⬇ Exporter</a>
        @can('create', App\Models\Employee::class)
            <a href="{{ route('hr.employees.create') }}" class="btn btn-primary">+ Nouvel employé</a>
        @endcan
    </x-page-header>

    @include('hr._tabs')

    <section class="grid grid-2">
        <article class="card stat"><span class="stat-label">Effectif actif</span><strong class="stat-value">{{ $headcount }}</strong></article>
        <article class="card stat"><span class="stat-label">Masse salariale de base (mensuelle)</span><strong class="stat-value">{{ App\Support\Format::money($payroll) }}</strong></article>
    </section>

    <section class="card">
        <x-search placeholder="Nom, matricule, poste, téléphone…">
            @if ($departments->isNotEmpty())
                <select name="department" class="input input-auto" aria-label="Service">
                    <option value="">Tous les services</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department }}" @selected(request('department') === $department)>{{ $department }}</option>
                    @endforeach
                </select>
            @endif
            <select name="filter" class="input input-auto" aria-label="Filtre">
                <option value="">Actifs</option>
                <option value="inactive" @selected(request('filter') === 'inactive')>Sortis / inactifs</option>
                <option value="all" @selected(request('filter') === 'all')>Tous</option>
            </select>
            <x-per-page />
        </x-search>

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Matricule</th><th>Nom</th><th>Poste</th><th>Contrat</th><th>Embauche</th><th class="text-right">Salaire de base</th></tr></thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td><code>{{ $employee->code }}</code></td>
                            <td><a href="{{ route('hr.employees.show', $employee) }}"><strong>{{ $employee->fullName() }}</strong></a>
                                @unless ($employee->is_active)<span class="pill pill-muted">Inactif</span>@endunless</td>
                            <td>{{ $employee->job_title ?: '—' }}@if ($employee->department)<br><small class="text-muted">{{ $employee->department }}</small>@endif</td>
                            <td>{{ $employee->contract_type->label() }}</td>
                            <td>{{ $employee->hired_on?->format('d/m/Y') ?? '—' }}</td>
                            <td class="text-right nowrap">{{ App\Support\Format::money($employee->base_salary) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucun employé.
                            @can('create', App\Models\Employee::class)<a href="{{ route('hr.employees.create') }}">Créer la première fiche</a>@endcan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $employees->links() }}
    </section>
@endsection
