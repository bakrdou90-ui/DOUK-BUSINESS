@extends('layouts.app')

@section('title', 'Journal d\'audit')

@section('content')
    <x-page-header title="Journal d'audit" subtitle="Toutes les créations, modifications et suppressions dans {{ $currentCompany->name }}." />

    <section class="card">
        <x-search placeholder="Élément concerné…">
            <select name="subject" class="input input-auto" aria-label="Type">
                <option value="">Tous les types</option>
                @foreach ($subjects as $class => $label)
                    <option value="App\Models\{{ $class }}" @selected(request('subject') === 'App\\Models\\'.$class)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="user" class="input input-auto" aria-label="Utilisateur">
                <option value="">Tous les utilisateurs</option>
                @foreach ($users as $id => $name)<option value="{{ $id }}" @selected(request('user') == $id)>{{ $name }}</option>@endforeach
            </select>
        </x-search>

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Élément</th><th>Détail des changements</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ App\Support\Format::datetime($log->created_at) }}</td>
                            <td>{{ $log->user?->name ?? 'Système' }}</td>
                            <td><span @class(['pill', 'pill-success' => $log->event === 'created', 'pill-info' => $log->event === 'updated', 'pill-danger' => $log->event === 'deleted'])>{{ $log->eventLabel() }}</span></td>
                            <td><small class="text-muted">{{ $log->subjectName() }}</small><br><strong>{{ $log->subject_label }}</strong></td>
                            <td class="changes">
                                @if ($log->event === 'updated')
                                    @foreach ($log->changes ?? [] as $field => $change)
                                        <div><span class="text-muted">{{ __('attributes.'.$field) }} :</span>
                                            <del>{{ App\Models\ActivityLog::displayValue($field, $change['old']) }}</del>
                                            → <strong>{{ App\Models\ActivityLog::displayValue($field, $change['new']) }}</strong></div>
                                    @endforeach
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Aucune activité enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </section>
@endsection
