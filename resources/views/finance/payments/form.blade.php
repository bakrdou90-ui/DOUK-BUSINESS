@extends('layouts.app')

@php
    $K = App\Enums\PaymentKind::class;
    $partnerKind = in_array($kind, [$K::CustomerPayment, $K::SupplierPayment], true);
    $isCustomer = $kind === $K::CustomerPayment;
    $partnerField = $isCustomer ? 'customer_id' : 'supplier_id';
    $partners = $isCustomer ? $customers : $suppliers;
    $defaultAmount = $prefill ? App\Support\Format::quantity($prefill->balance()) : null;
    $defaultMethod = $accounts->first()?->type === App\Enums\TreasuryAccountType::Cash ? 'cash' : null;
@endphp
@section('title', $kind->label())

@section('content')
    <x-page-header :title="'Nouvelle opération : '.mb_strtolower($kind->label())" />

    <div class="kind-switch">
        @foreach ($K::entry() as $k)
            <a href="{{ route('finance.payments.create', ['kind' => $k->value]) }}" @class(['btn', 'btn-sm', 'btn-primary' => $k === $kind, 'btn-light' => $k !== $kind])>{{ $k->label() }}</a>
        @endforeach
        <a href="{{ route('finance.payments.transfer') }}" class="btn btn-sm btn-light">Virement entre comptes</a>
    </div>

    @if ($accounts->isEmpty())
        <div class="alert alert-info">Aucun compte actif. <a href="{{ route('finance.accounts.create') }}">Créez une caisse ou un compte bancaire</a>.</div>
    @endif

    <form method="POST" action="{{ route('finance.payments.store') }}" class="form">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind->value }}">

        <section class="card">
            <div class="form-grid">
                @if ($partnerKind)
                    <div class="field span-2">
                        <label for="{{ $partnerField }}">{{ $isCustomer ? 'Client' : 'Fournisseur' }} <span class="required">*</span></label>
                        <select id="{{ $partnerField }}" name="{{ $partnerField }}" required @class(['input', 'is-invalid' => $errors->has($partnerField)])
                                data-navigate-on-change="{{ route('finance.payments.create', ['kind' => $kind->value]) }}" data-param="partner">
                            <option value="">— Choisir —</option>
                            @foreach ($partners as $partner)
                                <option value="{{ $partner->id }}" @selected((string) old($partnerField, $partnerId) === (string) $partner->id)>{{ $partner->name }} ({{ $partner->code }})</option>
                            @endforeach
                        </select>
                        <p class="field-hint">Choisir un {{ $isCustomer ? 'client' : 'fournisseur' }} affiche ses factures à régler.</p>
                        @error($partnerField)<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                @else
                    <x-select name="transaction_category_id" label="Catégorie" :options="$categories->all()" placeholder="— Choisir —" required />
                    <x-input name="payee" :label="$kind === $K::Expense ? 'Bénéficiaire' : 'Payeur'" />
                @endif
                <div class="field">
                    <label for="treasury_account_id">Compte <span class="required">*</span></label>
                    <select id="treasury_account_id" name="treasury_account_id" required @class(['input', 'is-invalid' => $errors->has('treasury_account_id')])>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) old('treasury_account_id') === (string) $account->id)>{{ $account->type->icon() }} {{ $account->label() }}</option>
                        @endforeach
                    </select>
                    @error('treasury_account_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <x-input name="paid_on" label="Date" type="date" :value="$today" required />
                <x-input name="amount" label="Montant (devise du compte)" :value="$defaultAmount" inputmode="decimal" required data-payment-amount />
                <x-select name="method" label="Mode de paiement" :options="$methods" :value="$defaultMethod" placeholder="—" />
                <x-input name="reference" label="Référence" hint="N° de chèque, ID de transaction Wave…" />
                <x-input name="exchange_rate" label="Taux de change" inputmode="decimal" hint="Seulement pour un compte en devise étrangère (vide : dernier taux enregistré)." />
            </div>
        </section>

        @if ($partnerKind && $partnerId)
            <section class="card">
                <h3 class="card-title">Factures à régler</h3>
                @if ($invoices->isEmpty())
                    <div class="alert alert-info">Aucune facture ouverte pour ce {{ $isCustomer ? 'client' : 'fournisseur' }} : un règlement doit être imputé sur une facture émise.</div>
                @else
                    <p class="text-muted">Laissez les montants vides pour imputer automatiquement sur les factures les plus anciennes.</p>
                    <div class="table-wrapper">
                        <table class="table table-stack">
                            <thead><tr><th>Facture</th><th>Date</th><th>Échéance</th><th class="text-right">Total</th><th class="text-right">Reste dû</th><th class="col-num">Imputer</th></tr></thead>
                            <tbody>
                                @foreach ($invoices as $invoice)
                                    <tr>
                                        <td>{{ $invoice->number }}@if ($invoice->reference)<br><small class="text-muted">{{ $invoice->reference }}</small>@endif</td>
                                        <td>{{ $invoice->issued_on->format('d/m/Y') }}</td>
                                        <td @class(['stock-low' => $invoice->isOverdue()])>{{ $invoice->due_on?->format('d/m/Y') ?? '—' }}</td>
                                        <td class="text-right nowrap">{{ App\Support\Format::money($invoice->total) }}</td>
                                        <td class="text-right nowrap">{{ App\Support\Format::money($invoice->balance()) }}</td>
                                        <td>
                                            <input type="text" name="allocations[{{ $invoice->id }}]" inputmode="decimal" aria-label="Montant imputé sur {{ $invoice->number }}"
                                                   value="{{ old('allocations.'.$invoice->id, $prefill?->is($invoice) ? App\Support\Format::quantity($invoice->balance()) : '') }}"
                                                   data-allocation data-balance="{{ $invoice->balance() }}" @class(['input', 'is-invalid' => $errors->has('allocations.'.$invoice->id)])>
                                            @error('allocations.'.$invoice->id)<p class="field-error">{{ $message }}</p>@enderror
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif

        <section class="card">
            <x-textarea name="notes" label="Remarques" />
            <div class="form-actions">
                <a href="{{ route('finance.payments.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer</button>
            </div>
        </section>
    </form>
@endsection
