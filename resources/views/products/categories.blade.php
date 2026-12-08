@extends('layouts.app')

@section('title', 'Catégories')

@section('content')
    <x-page-header title="Catégories de produits" />

    <div class="grid grid-sidebar">
        <section class="card">
            <table class="table table-stack">
                <thead><tr><th>Nom</th><th>Catégorie parente</th><th class="text-right">Produits</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td><strong>{{ $category->name }}</strong>@if ($category->description)<br><small class="text-muted">{{ $category->description }}</small>@endif</td>
                            <td>{{ $category->parent?->name ?? '—' }}</td>
                            <td class="text-right"><a href="{{ route('products.index', ['category' => $category->id]) }}">{{ $category->products_count }}</a></td>
                            <td class="text-right actions">
                                @can('products.manage')
                                    <a href="{{ route('categories.edit', $category) }}" class="btn btn-light btn-sm">Modifier</a>
                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" class="inline" data-confirm="Supprimer la catégorie « {{ $category->name }} » ?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger-light btn-sm">Supprimer</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Aucune catégorie.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        @can('products.manage')
            <form method="POST" action="{{ $editing ? route('categories.update', $editing) : route('categories.store') }}" class="card form">
                @csrf
                @if ($editing) @method('PUT') @endif
                <h3 class="card-title">{{ $editing ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}</h3>
                <x-input name="name" label="Nom" :value="$editing?->name" required />
                <x-select name="parent_id" label="Catégorie parente" :options="$categories->except($editing?->id)->pluck('name', 'id')->all()" :value="$editing?->parent_id" placeholder="— Aucune —" />
                <x-input name="description" label="Description" :value="$editing?->description" />
                <div class="form-actions">
                    @if ($editing)<a href="{{ route('categories.index') }}" class="btn btn-link">Annuler</a>@endif
                    <button type="submit" class="btn btn-primary">{{ $editing ? 'Enregistrer' : 'Ajouter' }}</button>
                </div>
            </form>
        @endcan
    </div>
@endsection
