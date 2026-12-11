@extends('layouts.app')

@section('title', 'Payer le salaire')

@section('content')
    <x-page-header :title="'Payer le salaire de '.$payslip->employee->fullName()" :subtitle="$payslip->periodLabel().' · net à payer '.App\Support\Format::money($payslip->net_pay)" />

    <form method="POST" action="{{ route('hr.payslips.pay.store', $payslip) }}" class="form card">
        @csrf
        <div class="form-grid">
            <x-select name="treasury_account_id" label="Payé depuis" :options="$accounts->mapWithKeys(fn ($a) => [$a->id => $a->name.' ('.$a->currency.')'])->all()" :value="$accounts->first()?->id" required />
            <x-input name="paid_on" label="Date du paiement" type="date" :value="$today" required />
            <x-select name="method" label="Mode de paiement" :options="$methods" placeholder="—" />
            <x-input name="reference" label="Référence" :value="$payslip->number" />
        </div>
        <p class="field-hint">Le décaissement est enregistré dans la trésorerie et comptabilisé (422 Personnel, rémunérations dues).</p>
        <div class="form-actions">
            <a href="{{ route('hr.payslips.show', $payslip) }}" class="btn btn-link">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-text="Paiement…">Enregistrer le paiement</button>
        </div>
    </form>
@endsection
