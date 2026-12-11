<?php

namespace App\Http\Controllers\Finance;

use App\Actions\Finance\SaveTreasuryAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\TreasuryAccountRequest;
use App\Models\Payment;
use App\Models\TreasuryAccount;
use App\Support\Csv;
use App\Support\CurrentCompany;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Comptes de trésorerie et relevé de chaque compte.
 */
class TreasuryAccountController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', TreasuryAccount::class);
        $accounts = TreasuryAccount::orderByDesc('is_active')->orderByDesc('is_default')->orderBy('name')->get();
        $balances = $accounts->mapWithKeys(fn ($a) => [$a->id => $a->balance()]);

        return view('finance.accounts.index', [
            'accounts' => $accounts,
            'balances' => $balances,
            // Total en monnaie de l'entreprise : comptes dans cette devise uniquement (les autres sont affichés à part).
            'total' => $accounts->where('is_active', true)->where('currency', app(CurrentCompany::class)->get()->currency)
                ->sum(fn ($a) => $balances[$a->id]),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', TreasuryAccount::class);

        return view('finance.accounts.form', ['account' => new TreasuryAccount([
            'type' => 'bank', 'currency' => app(CurrentCompany::class)->get()->currency,
            'opened_on' => now(Format::timezone())->toDateString(),
        ])]);
    }

    public function store(TreasuryAccountRequest $request, SaveTreasuryAccount $action): RedirectResponse
    {
        $account = $action->create($request->validated());

        return redirect()->route('finance.accounts.show', $account)->with('status', "Compte « {$account->name} » créé.");
    }

    public function show(Request $request, TreasuryAccount $account): View
    {
        $this->authorize('view', $account);
        [$from, $to] = $this->period($request);

        $opening = $account->balance(Carbon::parse($from)->subDay()->toDateString());
        $payments = $account->payments()->with(['customer', 'supplier', 'category', 'transferPayment.account', 'employee'])
            ->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)->orderBy('paid_on')->orderBy('id')->get();

        $running = $opening;
        $rows = $payments->map(function (Payment $p) use (&$running) {
            if (! $p->isCancelled()) {
                $running = round($running + $p->signedAmount(), 2);
            }

            return ['payment' => $p, 'balance' => $running];
        });

        return view('finance.accounts.show', [
            'account' => $account, 'rows' => $rows, 'opening' => $opening, 'closing' => $running,
            'from' => $from, 'to' => $to,
            'in' => $payments->reject->isCancelled()->filter(fn ($p) => $p->kind->isIncoming())->sum('amount'),
            'out' => $payments->reject->isCancelled()->reject(fn ($p) => $p->kind->isIncoming())->sum('amount'),
        ]);
    }

    public function export(Request $request, TreasuryAccount $account): StreamedResponse
    {
        $this->authorize('view', $account);
        [$from, $to] = $this->period($request);
        $payments = $account->payments()->with(['customer', 'supplier', 'category', 'transferPayment.account', 'employee'])
            ->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)->validated()->orderBy('paid_on')->orderBy('id')->get();

        return Csv::download('releve-'.str($account->name)->slug().'-'.$from.'-'.$to.'.csv',
            ['Date', 'Numéro', 'Nature', 'Tiers', 'Catégorie', 'Référence', 'Entrée', 'Sortie', 'Devise'],
            (function () use ($payments) {
                foreach ($payments as $p) {
                    yield [$p->paid_on->format('d/m/Y'), $p->number, $p->kind->label(), $p->counterparty(), $p->category?->name,
                        $p->reference, $p->kind->isIncoming() ? (float) $p->amount : '', $p->kind->isIncoming() ? '' : (float) $p->amount, $p->currency];
                }
            })());
    }

    public function edit(TreasuryAccount $account): View
    {
        $this->authorize('update', $account);

        return view('finance.accounts.form', ['account' => $account]);
    }

    public function update(TreasuryAccountRequest $request, TreasuryAccount $account, SaveTreasuryAccount $action): RedirectResponse
    {
        $action->update($account, $request->validated());

        return redirect()->route('finance.accounts.show', $account)->with('status', 'Compte mis à jour.');
    }

    /** @return array{0: string, 1: string} période du relevé (par défaut : le mois en cours) */
    private function period(Request $request): array
    {
        $tz = Format::timezone();
        $date = fn (string $key) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($key)) && strtotime((string) $request->query($key))
            ? (string) $request->query($key) : null;
        $from = $date('from') ?? now($tz)->startOfMonth()->toDateString();
        $to = $date('to') ?? now($tz)->toDateString();

        return $from <= $to ? [$from, $to] : [$to, $from];
    }
}
