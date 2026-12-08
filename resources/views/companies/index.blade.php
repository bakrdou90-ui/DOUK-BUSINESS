@extends('layouts.app')

@section('title', 'Entreprises')

@section('content')
    <x-page-header title="Entreprises" subtitle="Les sociétés gérées dans DOUK BUSINESS.">
        @can('create', App\Models\Company::class)
            <a href="{{ route('companies.create') }}" class="btn btn-primary">+ Nouvelle entreprise</a>
        @endcan
    </x-page-header>

    <section class="card">
        <x-search placeholder="Nom de l'entreprise…" />

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead>
                    <tr>
                        <th>Entreprise</th>
                        <th>Ville</th>
                        <th>Devise</th>
                        <th>Membres</th>
                        <th>État</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($companies as $company)
                        <tr>
                            <td>
                                <strong>{{ $company->name }}</strong>
                                @if ($company->id === auth()->user()->current_company_id)
                                    <span class="pill pill-info">Active</span>
                                @endif
                                @if ($company->legal_name)<br><small class="text-muted">{{ $company->legal_name }}</small>@endif
                            </td>
                            <td>{{ $company->city ?: '—' }}</td>
                            <td>{{ $company->currency }}</td>
                            <td>{{ $company->users_count }}</td>
                            <td>
                                @if ($company->is_active)
                                    <span class="pill pill-success">Active</span>
                                @else
                                    <span class="pill pill-danger">Désactivée</span>
                                @endif
                            </td>
                            <td class="text-right actions">
                                @if ($company->is_active && ! ($company->id === auth()->user()->current_company_id))
                                    <form method="POST" action="{{ route('companies.switch', $company) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn btn-light btn-sm">Ouvrir</button>
                                    </form>
                                @endif
                                @can('update', $company)
                                    <a href="{{ route('companies.edit', $company) }}" class="btn btn-light btn-sm">Modifier</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucune entreprise pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $companies->links() }}
    </section>
@endsection
