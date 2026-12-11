@extends('layouts.app')

@section('title', 'Sauvegardes')

@section('content')
    <x-page-header title="Sauvegardes" :subtitle="'Sauvegarde automatique chaque jour à '.$time.' ; les '.$keep.' plus récentes sont conservées.'">
        <form method="POST" action="{{ route('admin.backups.store') }}" class="inline">
            @csrf
            <button type="submit" class="btn btn-primary" data-loading-text="Sauvegarde en cours…">Sauvegarder maintenant</button>
        </form>
    </x-page-header>

    <section class="card">
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Fichier</th><th>Date</th><th class="text-right">Taille</th><th></th></tr></thead>
                <tbody>
                    @forelse ($backups as $backup)
                        <tr>
                            <td><code>{{ $backup['name'] }}</code></td>
                            <td>{{ App\Support\Format::datetime($backup['created_at']) }}</td>
                            <td class="text-right">{{ Illuminate\Support\Number::fileSize($backup['size'], 1) }}</td>
                            <td class="actions nowrap">
                                <a href="{{ route('admin.backups.download', $backup['name']) }}" class="btn btn-link btn-sm">⬇ Télécharger</a>
                                <form method="POST" action="{{ route('admin.backups.destroy', $backup['name']) }}" class="inline" data-confirm="Supprimer la sauvegarde {{ $backup['name'] }} ?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-link btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Aucune sauvegarde pour l'instant. Cliquez sur « Sauvegarder maintenant ».</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h3 class="card-title">Bonnes pratiques</h3>
        <ul class="hint-list">
            <li>Téléchargez régulièrement une sauvegarde et gardez-en une copie <strong>hors du serveur</strong> (clé USB, Google Drive, autre serveur).</li>
            <li>La sauvegarde automatique nécessite la tâche planifiée (cron) décrite dans <code>docs/DEPLOIEMENT.md</code>.</li>
            <li>Restauration MySQL : <code>gunzip -c fichier.sql.gz | mysql -u utilisateur -p nom_de_la_base</code> (ou import phpMyAdmin).</li>
            <li>Dossier : <code>{{ $directory }}</code>@if ($freeSpace) — espace libre : {{ Illuminate\Support\Number::fileSize($freeSpace, 1) }}@endif.</li>
        </ul>
    </section>
@endsection
