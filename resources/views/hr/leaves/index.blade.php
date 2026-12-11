@extends('layouts.app')

@section('title', 'Congés et absences')

@section('content')
    <x-page-header title="Congés et absences" :subtitle="$pending ? $pending.' demande(s) en attente de décision.' : 'Aucune demande en attente.'">
        @can('create', App\Models\LeaveRequest::class)
            <a href="{{ route('hr.leaves.create') }}" class="btn btn-primary">+ Nouvelle demande</a>
        @endcan
    </x-page-header>

    @include('hr._tabs')

    @if ($absentToday->isNotEmpty())
        <div class="alert alert-info">Absents aujourd'hui : {{ $absentToday->map(fn ($l) => $l->employee->fullName().' ('.$l->type->label().', retour le '.$l->ends_on->copy()->addDay()->format('d/m').')')->implode(', ') }}.</div>
    @endif

    <section class="card">
        <form method="GET" class="search-bar">
            <select name="status" class="input input-auto" aria-label="État" data-autosubmit>
                <option value="">Tous les états</option>
                @foreach (App\Enums\LeaveStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <select name="employee" class="input input-auto" aria-label="Employé" data-autosubmit>
                <option value="">Tous les employés</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected((string) request('employee') === (string) $employee->id)>{{ $employee->fullName() }}</option>
                @endforeach
            </select>
            <x-per-page />
            <button class="btn btn-light">Filtrer</button>
        </form>

        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Employé</th><th>Type</th><th>Période</th><th class="text-right">Jours</th><th>État</th><th></th></tr></thead>
                <tbody>
                    @forelse ($leaves as $leave)
                        <tr>
                            <td><a href="{{ route('hr.employees.show', $leave->employee) }}">{{ $leave->employee->fullName() }}</a>
                                @if ($leave->reason)<br><small class="text-muted">{{ $leave->reason }}</small>@endif</td>
                            <td>{{ $leave->type->label() }}</td>
                            <td class="nowrap">{{ $leave->starts_on->format('d/m/Y') }} → {{ $leave->ends_on->format('d/m/Y') }}</td>
                            <td class="text-right">{{ App\Support\Format::quantity($leave->days) }}</td>
                            <td><span class="pill {{ $leave->status->pill() }}">{{ $leave->status->label() }}</span>
                                @if ($leave->decider)<br><small class="text-muted">{{ $leave->decider->name }}@if ($leave->decision_note) : {{ $leave->decision_note }}@endif</small>@endif</td>
                            <td class="actions nowrap">
                                @can('update', $leave)
                                    @if ($leave->status === App\Enums\LeaveStatus::Pending)
                                        <form method="POST" action="{{ route('hr.leaves.approve', $leave) }}" class="inline">@csrf<button class="btn btn-link btn-sm">Approuver</button></form>
                                        <form method="POST" action="{{ route('hr.leaves.reject', $leave) }}" class="inline" data-confirm="Refuser cette demande ?">@csrf<button class="btn btn-link btn-sm">Refuser</button></form>
                                    @endif
                                    @if (in_array($leave->status, [App\Enums\LeaveStatus::Pending, App\Enums\LeaveStatus::Approved], true))
                                        <form method="POST" action="{{ route('hr.leaves.cancel', $leave) }}" class="inline" data-confirm="Annuler cette demande ?">@csrf<button class="btn btn-link btn-sm">Annuler</button></form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucune demande de congé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $leaves->links() }}
    </section>
@endsection
