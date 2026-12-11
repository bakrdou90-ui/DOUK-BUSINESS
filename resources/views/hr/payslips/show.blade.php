@extends('layouts.app')

@php($money = fn ($v) => App\Support\Format::money($v))
@section('title', 'Bulletin '.$payslip->employee->fullName().' '.$payslip->periodLabel())

@section('content')
    <x-page-header :title="'Bulletin de paie — '.$payslip->periodLabel()" :subtitle="$payslip->employee->fullName().' · '.($payslip->number ?? 'brouillon')">
        <a href="{{ route('hr.payslips.print', $payslip) }}" class="btn btn-light" target="_blank" rel="noopener">🖨 Imprimer</a>
        @can('update', $payslip)
            @if ($payslip->status === App\Enums\PayslipStatus::Draft)
                <a href="{{ route('hr.payslips.edit', $payslip) }}" class="btn btn-light">Modifier</a>
                <form method="POST" action="{{ route('hr.payslips.validate', $payslip) }}" class="inline" data-confirm="Valider ce bulletin ? Il sera numéroté et comptabilisé, et ne sera plus modifiable.">
                    @csrf <button class="btn btn-primary">✓ Valider</button>
                </form>
            @elseif ($payslip->status === App\Enums\PayslipStatus::Validated)
                @can('create', App\Models\Payment::class)
                    <a href="{{ route('hr.payslips.pay', $payslip) }}" class="btn btn-primary">Payer le salaire</a>
                @endcan
            @endif
        @endcan
    </x-page-header>

    @include('hr._tabs')

    @if ($payslip->status === App\Enums\PayslipStatus::Cancelled)
        <div class="alert alert-danger">Bulletin annulé : l'écriture de paie a été contre-passée.</div>
    @endif

    <div>
        <section class="card">
            <h3 class="card-title">Calcul</h3>
            <div class="table-wrapper">@include('hr.payslips._breakdown')</div>
            @if ($payslip->notes)<p class="pre-line text-muted">{{ $payslip->notes }}</p>@endif
        </section>
        <section class="card">
            <h3 class="card-title">Synthèse</h3>
            <dl class="details">
                <dt>État</dt><dd><span class="pill {{ $payslip->status->pill() }}">{{ $payslip->status->label() }}</span></dd>
                <dt>Employé</dt><dd><a href="{{ route('hr.employees.show', $payslip->employee) }}">{{ $payslip->employee->fullName() }}</a> ({{ $payslip->employee->code }})</dd>
                <dt>Net à payer</dt><dd><strong>{{ $money($payslip->net_pay) }}</strong></dd>
                <dt>Coût employeur</dt><dd>{{ $money($payslip->employerCost()) }}</dd>
                @if ($payslip->validated_at)<dt>Validé le</dt><dd>{{ App\Support\Format::datetime($payslip->validated_at) }}</dd>@endif
                @if ($payslip->payment)
                    <dt>Paiement</dt><dd><a href="{{ route('finance.payments.show', $payslip->payment) }}">{{ $payslip->payment->number }}</a> — {{ $payslip->payment->account->name }}, le {{ $payslip->payment->paid_on->format('d/m/Y') }}</dd>
                @endif
                <dt>Préparé par</dt><dd>{{ $payslip->user?->name ?? '—' }}</dd>
            </dl>
            @if ($payslip->status === App\Enums\PayslipStatus::Paid)
                <p class="field-hint">Pour corriger un bulletin payé, annulez d'abord son paiement dans la trésorerie : le bulletin redevient « Validé ».</p>
            @endif
        </section>
    </div>

    @can('update', $payslip)
        @if (in_array($payslip->status, [App\Enums\PayslipStatus::Draft, App\Enums\PayslipStatus::Validated], true))
            <form method="POST" action="{{ route('hr.payslips.cancel', $payslip) }}" class="danger-zone"
                  data-confirm="{{ $payslip->status === App\Enums\PayslipStatus::Draft ? 'Supprimer ce bulletin brouillon ?' : 'Annuler ce bulletin ? Son écriture de paie sera contre-passée.' }}">
                @csrf
                <button type="submit" class="btn btn-danger-light btn-sm">{{ $payslip->status === App\Enums\PayslipStatus::Draft ? 'Supprimer le brouillon' : 'Annuler le bulletin' }}</button>
            </form>
        @endif
    @endcan
@endsection
