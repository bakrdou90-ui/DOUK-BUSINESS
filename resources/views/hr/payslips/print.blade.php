@extends('layouts.print')

@php($money = fn ($v) => App\Support\Format::money($v))
@section('title', 'Bulletin '.($payslip->number ?? $payslip->period))
@section('doc-title', 'Bulletin de paie')
@section('doc-number', $payslip->number ?? 'Brouillon')
@section('doc-meta')
    <p>Période : {{ $payslip->periodLabel() }}</p>
    <p>Du {{ $payslip->periodStart()->format('d/m/Y') }} au {{ $payslip->periodEnd()->format('d/m/Y') }}</p>
@endsection

@section('body')
    <section class="parties">
        <div class="party">
            <h2>Salarié</h2>
            <strong>{{ $payslip->employee->fullName() }}</strong>
            <span>Matricule : {{ $payslip->employee->code }}</span>
            @if ($payslip->employee->job_title)<span>Emploi : {{ $payslip->employee->job_title }}</span>@endif
            <span>Contrat : {{ $payslip->employee->contract_type->label() }}</span>
            @if ($payslip->employee->hired_on)<span>Entré le : {{ $payslip->employee->hired_on->format('d/m/Y') }}</span>@endif
            @if ($payslip->employee->social_security_number)<span>N° IPRES / CSS : {{ $payslip->employee->social_security_number }}</span>@endif
        </div>
        <div class="party">
            <h2>Paiement</h2>
            <span>État : {{ $payslip->status->label() }}</span>
            @if ($payslip->paid_at)<span>Payé le : {{ App\Support\Format::date($payslip->paid_at) }}</span>@endif
            @if ($payslip->employee->bank_account)<span>Compte : {{ $payslip->employee->bank_account }}</span>@endif
            @if ($payslip->status === App\Enums\PayslipStatus::Cancelled)<span class="stamp">Annulé</span>@endif
        </div>
    </section>

    @include('hr.payslips._breakdown')

    <div class="summary">
        <p class="words">Net à payer : <strong>{{ App\Support\AmountInWords::money($payslip->net_pay, $company->currency) }}</strong>.</p>
        <dl class="totals"><dt class="grand">Net à payer</dt><dd class="grand">{{ $money($payslip->net_pay) }}</dd></dl>
    </div>

    <p class="notes">Pour vous aider à faire valoir vos droits, conservez ce bulletin sans limitation de durée.</p>

    <section class="signatures">
        <div>Le salarié</div>
        <div>Pour {{ $company->name }}</div>
    </section>
@endsection
