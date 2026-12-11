@extends('layouts.app')

@section('title', 'Plan comptable')

@section('content')
    <x-page-header title="Plan comptable" subtitle="Plan SYSCOHADA révisé. Ajoutez des sous-comptes (ex. 5211 Banque CBAO) selon vos besoins." />

    @include('accounting._tabs')

    @can('create', App\Models\LedgerAccount::class)
        <section class="card">
            <form method="POST" action="{{ route('accounting.accounts.store') }}" class="search-bar">
                @csrf
                <input type="text" name="code" value="{{ old('code') }}" class="input input-auto" placeholder="N° (ex. 5211)" inputmode="numeric" maxlength="12" required aria-label="Numéro du compte">
                <input type="text" name="name" value="{{ old('name') }}" class="input" placeholder="Intitulé du compte" maxlength="255" required aria-label="Intitulé du compte">
                <button class="btn btn-primary">Ajouter le compte</button>
            </form>
            @error('code')<p class="field-error">{{ $message }}</p>@enderror
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </section>
    @endcan

    <section class="card">
        <div class="table-wrapper">
            <table class="table">
                <thead><tr><th>Compte</th><th>Intitulé</th><th class="text-right">Lignes d'écriture</th><th></th></tr></thead>
                <tbody>
                    @foreach ($classes as $class => $accounts)
                        <tr class="class-row"><th colspan="4">{{ App\Support\Syscohada::classLabel((int) $class) }}</th></tr>
                        @foreach ($accounts as $account)
                            <tr>
                                <td><code>{{ $account->code }}</code></td>
                                <td @class(['text-muted' => ! $account->is_active])>{{ $account->name }}@unless ($account->is_active) (désactivé)@endunless</td>
                                <td class="text-right">
                                    @if ($account->lines_count)
                                        <a href="{{ route('accounting.ledger', ['account' => $account->id]) }}">{{ $account->lines_count }}</a>
                                    @else
                                        <span class="text-muted">0</span>
                                    @endif
                                </td>
                                <td class="actions">
                                    @can('update', $account)
                                        <form method="POST" action="{{ route('accounting.accounts.toggle', $account) }}" class="inline">@csrf
                                            <button class="btn btn-link btn-sm">{{ $account->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
