@extends('layouts.app')

@section('title', $employee->fullName())

@section('content')
    <x-page-header :title="$employee->fullName()" :subtitle="collect([$employee->code, $employee->job_title, $employee->department])->filter()->implode(' · ')">
        @can('create', App\Models\LeaveRequest::class)
            <a href="{{ route('hr.leaves.create', ['employee' => $employee->id]) }}" class="btn btn-light">Demande de congé</a>
        @endcan
        @can('update', $employee)
            <a href="{{ route('hr.employees.edit', $employee) }}" class="btn btn-primary">Modifier</a>
        @endcan
    </x-page-header>

    @include('hr._tabs')

    <section class="grid grid-3">
        <article class="card stat"><span class="stat-label">Salaire de base</span><strong class="stat-value">{{ App\Support\Format::money($employee->base_salary) }}</strong></article>
        <article class="card stat"><span class="stat-label">Solde de congés payés</span><strong class="stat-value">{{ App\Support\Format::quantity($leaveBalance) }} j</strong></article>
        <article class="card stat"><span class="stat-label">Contrat</span><strong class="stat-value">{{ $employee->contract_type->label() }}</strong></article>
    </section>

    <div class="grid grid-sidebar">
        <div>
            <section class="card">
                <h3 class="card-title">Bulletins de paie</h3>
                <table class="table table-stack">
                    <thead><tr><th>Période</th><th>N°</th><th class="text-right">Brut</th><th class="text-right">Net à payer</th><th>État</th></tr></thead>
                    <tbody>
                        @forelse ($payslips as $payslip)
                            <tr @class(['cancelled' => $payslip->status === App\Enums\PayslipStatus::Cancelled])>
                                <td><a href="{{ route('hr.payslips.show', $payslip) }}">{{ $payslip->periodLabel() }}</a></td>
                                <td>{{ $payslip->number ?? '—' }}</td>
                                <td class="text-right nowrap">{{ App\Support\Format::money($payslip->gross) }}</td>
                                <td class="text-right nowrap">{{ App\Support\Format::money($payslip->net_pay) }}</td>
                                <td><span class="pill {{ $payslip->status->pill() }}">{{ $payslip->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Aucun bulletin.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
            <section class="card">
                <h3 class="card-title">Congés et absences</h3>
                <table class="table table-stack">
                    <thead><tr><th>Type</th><th>Du</th><th>Au</th><th class="text-right">Jours</th><th>État</th></tr></thead>
                    <tbody>
                        @forelse ($leaves as $leave)
                            <tr>
                                <td>{{ $leave->type->label() }}</td>
                                <td>{{ $leave->starts_on->format('d/m/Y') }}</td>
                                <td>{{ $leave->ends_on->format('d/m/Y') }}</td>
                                <td class="text-right">{{ App\Support\Format::quantity($leave->days) }}</td>
                                <td><span class="pill {{ $leave->status->pill() }}">{{ $leave->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Aucune demande.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
        <section class="card">
            <h3 class="card-title">Fiche</h3>
            <dl class="details">
                <dt>Matricule</dt><dd>{{ $employee->code }}</dd>
                <dt>État</dt><dd>{{ $employee->is_active ? 'Actif' : 'Inactif' }}</dd>
                <dt>Embauche</dt><dd>{{ $employee->hired_on?->format('d/m/Y') ?? '—' }}</dd>
                @if ($employee->left_on)<dt>Sortie</dt><dd>{{ $employee->left_on->format('d/m/Y') }}</dd>@endif
                <dt>Téléphone</dt><dd>{{ $employee->phone ?: '—' }}</dd>
                <dt>E-mail</dt><dd>{{ $employee->email ?: '—' }}</dd>
                <dt>Adresse</dt><dd>{{ $employee->address ?: '—' }}</dd>
                <dt>Naissance</dt><dd>{{ $employee->birth_date?->format('d/m/Y') ?? '—' }}</dd>
                <dt>CNI</dt><dd>{{ $employee->id_number ?: '—' }}</dd>
                <dt>N° IPRES / CSS</dt><dd>{{ $employee->social_security_number ?: '—' }}</dd>
                <dt>Paiement</dt><dd>{{ $employee->bank_account ?: '—' }}</dd>
                <dt>Congés acquis</dt><dd>{{ App\Support\Format::quantity($employee->leave_days_per_month) }} j / mois</dd>
                @if ($employee->notes)<dt>Remarques</dt><dd class="pre-line">{{ $employee->notes }}</dd>@endif
            </dl>
        </section>
    </div>

    @can('delete', $employee)
        @if ($payslips->isEmpty() && $leaves->isEmpty())
            <form method="POST" action="{{ route('hr.employees.destroy', $employee) }}" class="danger-zone" data-confirm="Supprimer la fiche de {{ $employee->fullName() }} ?">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger-light btn-sm">Supprimer la fiche</button>
            </form>
        @endif
    @endcan
@endsection
