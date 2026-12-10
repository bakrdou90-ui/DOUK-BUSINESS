@extends('layouts.app')

@section('title', $labels['title'])

@section('content')
    <x-page-header :title="$labels['title']" :subtitle="$labels['route'] === 'customers' ? 'Vos clients, leurs coordonnées et leurs achats.' : 'Vos fournisseurs et leurs coordonnées.'">
        <a href="{{ route($labels['route'].'.export', request()->query()) }}" class="btn btn-light">⬇ Exporter</a>
        @can('create', $model)
            <a href="{{ route($labels['route'].'.create') }}" class="btn btn-primary">+ {{ $labels['new'] }}</a>
        @endcan
    </x-page-header>

    <section class="card">
        <x-search placeholder="Nom, code, téléphone, e-mail, NINEA…">
            <select name="filter" class="input input-auto" aria-label="Filtre">
                <option value="">Actifs</option>
                <option value="inactive" @selected(request('filter') === 'inactive')>Désactivés</option>
                <option value="all" @selected(request('filter') === 'all')>Tous</option>
            </select>
            <x-per-page />
        </x-search>

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead>
                    <tr><th>Code</th><th>Nom</th><th>Téléphone</th><th>Ville</th><th>Type</th><th>État</th></tr>
                </thead>
                <tbody>
                    @forelse ($partners as $partner)
                        <tr>
                            <td><code>{{ $partner->code }}</code></td>
                            <td><a href="{{ route($labels['route'].'.show', $partner) }}"><strong>{{ $partner->name }}</strong></a>
                                @if ($partner->contact_name)<br><small class="text-muted">{{ $partner->contact_name }}</small>@endif
                            </td>
                            <td>{{ $partner->phone ?: '—' }}</td>
                            <td>{{ $partner->city ?: '—' }}</td>
                            <td>{{ $partner->type->label() }}</td>
                            <td>@if ($partner->is_active)<span class="pill pill-success">Actif</span>@else<span class="pill pill-muted">Désactivé</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucun {{ $labels['singular'] }} trouvé.
                            @can('create', $model)<a href="{{ route($labels['route'].'.create') }}">Créer le premier {{ $labels['singular'] }}</a>@endcan
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $partners->links() }}
    </section>
@endsection
