@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::money($v))
@section('title', 'Paie '.$periodLabel)

@section('content')
    <x-page-header title="Paie" :subtitle="$periodLabel">
        <a href="{{ route('hr.payslips.export', ['period' => $period]) }}" class="btn btn-light">⬇ Livre de paie</a>
        @can('create', App\Models\Payslip::class)
            @if ($payslips->contains('status', App\Enums\PayslipStatus::Draft))
                <form method="POST" action="{{ route('hr.payslips.validate-all') }}" class="inline" data-confirm="Valider tous les bulletins brouillons de {{ $periodLabel }} ? Ils seront numérotés et comptabilisés.">
                    @csrf <input type="hidden" name="period" value="{{ $period }}">
                    <button class="btn btn-light">✓ Tout valider</button>
                </form>
            @endif
            <form method="POST" action="{{ route('hr.payslips.generate') }}" class="inline">
                @csrf <input type="hidden" name="period" value="{{ $period }}">
                <button class="btn btn-primary">Préparer les bulletins du mois</button>
            </form>
        @endcan
    </x-page-header>

    @include('hr._tabs')

    <section class="grid grid-4">
        <article class="card stat"><span class="stat-label">Salaires bruts</span><strong class="stat-value">{{ $money($totals['gross']) }}</strong></article>
        <article class="card stat"><span class="stat-label">Nets à payer</span><strong class="stat-value">{{ $money($totals['net']) }}</strong></article>
        <article class="card stat"><span class="stat-label">Charges patronales</span><strong class="stat-value">{{ $money($totals['employer']) }}</strong></article>
        <article class="card stat"><span class="stat-label">Reste à payer</span><strong class="stat-value amount-out">{{ $money($totals['to_pay']) }}</strong></article>
    </section>

    <section class="card">
        <form method="GET" class="search-bar">
            <label>Mois <input type="month" name="period" value="{{ $period }}" class="input input-auto"></label>
            <button class="btn btn-light">Afficher</button>
        </form>
        <div class="table-wrapper">
            <table class="table table-stack">
                <thead><tr><th>Employé</th><th>N°</th><th class="text-right">Brut</th><th class="text-right">Retenues</th><th class="text-right">Net à payer</th><th class="text-right">Coût employeur</th><th>État</th></tr></thead>
                <tbody>
                    @forelse ($payslips as $payslip)
                        <tr @class(['cancelled' => $payslip->status === App\Enums\PayslipStatus::Cancelled])>
                            <td><a href="{{ route('hr.payslips.show', $payslip) }}"><strong>{{ $payslip->employee->fullName() }}</strong></a><br><small class="text-muted">{{ $payslip->employee->code }}</small></td>
                            <td>{{ $payslip->number ?? '—' }}</td>
                            <td class="text-right nowrap">{{ $money($payslip->gross) }}</td>
                            <td class="text-right nowrap">{{ $money((float) $payslip->employee_contributions + (float) $payslip->income_tax + (float) $payslip->advances) }}</td>
                            <td class="text-right nowrap"><strong>{{ $money($payslip->net_pay) }}</strong></td>
                            <td class="text-right nowrap">{{ $money($payslip->employerCost()) }}</td>
                            <td><span class="pill {{ $payslip->status->pill() }}">{{ $payslip->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Aucun bulletin pour {{ $periodLabel }}. Cliquez sur « Préparer les bulletins du mois » : un brouillon est créé pour chaque employé actif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
