@extends('layouts.app')

@section('title', 'Taux de change')

@section('content')
    <x-page-header title="Taux de change" :subtitle="'Valeur d\'une unité de devise en '.$currentCompany->currency.'. Le taux le plus récent à la date d\'une opération est utilisé.'" />

    @include('finance._tabs')

    <div class="grid grid-sidebar">
        <section class="card">
            <h3 class="card-title">Historique</h3>
            <table class="table table-stack">
                <thead><tr><th>Devise</th><th>Depuis le</th><th class="text-right">1 unité =</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rates as $rate)
                        <tr>
                            <td><strong>{{ $rate->currency }}</strong></td>
                            <td>{{ $rate->valid_on->format('d/m/Y') }}</td>
                            <td class="text-right">{{ rtrim(rtrim(number_format((float) $rate->rate, 6, ',', ' '), '0'), ',') }} {{ $currentCompany->currency }}</td>
                            <td class="actions">
                                @can('delete', $rate)
                                    <form method="POST" action="{{ route('finance.rates.destroy', $rate) }}" class="inline" data-confirm="Supprimer ce taux ?">
                                        @csrf @method('DELETE')<button class="btn btn-link btn-sm">Supprimer</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Aucun taux. Le franc CFA (XOF) est lié à l'euro : 1 EUR = 655,957 XOF.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        @can('create', App\Models\ExchangeRate::class)
            <form method="POST" action="{{ route('finance.rates.store') }}" class="card form">
                @csrf
                <h3 class="card-title">Ajouter un taux</h3>
                <div class="field">
                    <label for="currency">Devise <span class="required">*</span></label>
                    <input id="currency" name="currency" list="currency-list" maxlength="3" required value="{{ old('currency', 'EUR') }}" @class(['input', 'is-invalid' => $errors->has('currency')])>
                    <datalist id="currency-list">@foreach ($currencies as $c)<option value="{{ $c }}">@endforeach</datalist>
                    @error('currency')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <x-input name="rate" :label="'Valeur en '.$currentCompany->currency" inputmode="decimal" required />
                <x-input name="valid_on" label="À partir du" type="date" :value="$today" required />
                <button class="btn btn-primary">Enregistrer</button>
            </form>
        @endcan
    </div>
@endsection
