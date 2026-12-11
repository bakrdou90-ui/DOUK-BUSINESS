@extends('layouts.app')

@php
    $purchase = $kind->isPurchase();
    $prefix = $kind->routePrefix();
    $partnerField = $purchase ? 'supplier_id' : 'customer_id';
    $rows = App\Support\DocumentForm::rows($invoice);
    $decimals = App\Support\DocumentForm::decimals($currentCompany->currency);
    $title = $invoice->exists ? 'Modifier le brouillon' : ($purchase ? 'Saisir une facture fournisseur' : 'Nouvelle facture');
@endphp
@section('title', $title)

@section('content')
    <x-page-header :title="$title" subtitle="Brouillon : le numéro définitif est attribué à l'émission." />

    <form method="POST" action="{{ $invoice->exists ? route($prefix.'.update', $invoice) : route($prefix.'.store') }}"
          class="form" data-sale-form data-decimals="{{ $decimals }}" data-currency="{{ $currentCompany->currency }}">
        @csrf
        @if ($invoice->exists) @method('PUT') @endif

        <section class="card">
            <div class="form-grid">
                <div class="field span-2">
                    <label for="{{ $partnerField }}">{{ $purchase ? 'Fournisseur' : 'Client' }} <span class="required">*</span></label>
                    <select id="{{ $partnerField }}" name="{{ $partnerField }}" required @class(['input', 'is-invalid' => $errors->has($partnerField)])>
                        <option value="">— Choisir —</option>
                        @foreach ($partners as $partner)
                            <option value="{{ $partner->id }}" @selected((string) old($partnerField, $invoice->{$partnerField}) === (string) $partner->id)>{{ $partner->name }} ({{ $partner->code }})</option>
                        @endforeach
                    </select>
                    @error($partnerField)<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <x-input name="issued_on" label="Date de facture" type="date" :value="$invoice->issued_on?->format('Y-m-d') ?? $invoice->issued_on" required />
                <x-input name="due_on" label="Échéance" type="date" :value="$invoice->due_on?->format('Y-m-d')" hint="Vide : calculée selon le délai de paiement." />
                @if ($purchase)
                    <x-input name="reference" label="N° de facture du fournisseur" :value="$invoice->reference" required />
                @else
                    <x-input name="reference" label="Référence client" :value="$invoice->reference" />
                    @unless ($invoice->sale_id)
                        <x-select name="warehouse_id" label="Sortir le stock du dépôt" :options="$warehouses->all()" :value="$invoice->warehouse_id"
                                  placeholder="— Ne pas toucher au stock —" hint="Vente comptoir : le stock sort à l'émission de la facture." />
                    @endunless
                @endif
            </div>
            @if ($invoice->sale_id)<p class="field-hint">Facture de la commande {{ $invoice->sale?->number }} : le stock sort par les bons de livraison.</p>@endif
        </section>

        @include('documents._lines_editor', ['rows' => $rows, 'document' => $invoice, 'priceField' => $purchase ? 'purchase_price' : 'sale_price'])

        <section class="card">
            <x-textarea name="notes" :label="$purchase ? 'Remarques internes' : 'Conditions et mentions (imprimées sur la facture)'" :value="$invoice->notes" />
            <div class="form-actions">
                <a href="{{ $invoice->exists ? route($prefix.'.show', $invoice) : route($prefix.'.index') }}" class="btn btn-link">Annuler</a>
                <button type="submit" class="btn btn-primary" data-loading-text="Enregistrement…">Enregistrer le brouillon</button>
            </div>
        </section>
    </form>
@endsection
