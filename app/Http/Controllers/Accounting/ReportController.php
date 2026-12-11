<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Support\Csv;
use App\Support\CurrentCompany;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * États comptables : balance générale et grand livre, sur une période.
 */
class ReportController extends Controller
{
    public function trialBalance(Request $request): View
    {
        $this->authorize('viewAny', JournalEntry::class);
        [$from, $to] = $this->period($request);

        return view('accounting.reports.trial-balance', ['rows' => $this->balanceRows($from, $to), 'from' => $from, 'to' => $to]);
    }

    public function trialBalanceExport(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', JournalEntry::class);
        [$from, $to] = $this->period($request);
        $rows = $this->balanceRows($from, $to);

        return Csv::download("balance-{$from}-{$to}.csv",
            ['Compte', 'Intitulé', 'Solde initial débit', 'Solde initial crédit', 'Mouvements débit', 'Mouvements crédit', 'Solde final débit', 'Solde final crédit'],
            $rows->map(fn ($r) => [$r['code'], $r['name'], $r['opening_debit'], $r['opening_credit'], $r['debit'], $r['credit'], $r['closing_debit'], $r['closing_credit']]));
    }

    public function ledger(Request $request): View
    {
        $this->authorize('viewAny', JournalEntry::class);
        [$from, $to] = $this->period($request);
        $accounts = LedgerAccount::orderBy('code')->get(['id', 'code', 'name']);
        $account = $accounts->firstWhere('id', $request->integer('account')) ?? $accounts->firstWhere('code', '571');

        return view('accounting.reports.ledger', [
            'accounts' => $accounts, 'account' => $account, 'from' => $from, 'to' => $to,
            ...($account ? $this->ledgerRows($account, $from, $to) : ['opening' => 0, 'rows' => collect(), 'closing' => 0]),
        ]);
    }

    public function ledgerExport(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', JournalEntry::class);
        [$from, $to] = $this->period($request);
        $account = LedgerAccount::findOrFail($request->integer('account'));
        $data = $this->ledgerRows($account, $from, $to);

        return Csv::download("grand-livre-{$account->code}-{$from}-{$to}.csv",
            ['Date', 'Journal', 'N° écriture', 'Libellé', 'Débit', 'Crédit', 'Solde'],
            $data['rows']->map(fn ($r) => [$r['line']->entry->entry_date->format('d/m/Y'), $r['line']->entry->journal->code, $r['line']->entry->number,
                $r['line']->label ?: $r['line']->entry->label, (float) $r['line']->debit, (float) $r['line']->credit, $r['balance']])
                ->prepend(['', '', '', 'Solde au '.$from, '', '', $data['opening']]));
    }

    /** @return Collection<int, array<string, mixed>> */
    private function balanceRows(string $from, string $to): Collection
    {
        $companyId = app(CurrentCompany::class)->id();
        $sums = fn (string $operator, string $date, ?string $to = null) => DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.company_id', $companyId)
            ->where('journal_entries.entry_date', $operator, $date)
            ->when($to, fn ($q) => $q->where('journal_entries.entry_date', '<=', $to))
            ->groupBy('journal_lines.ledger_account_id')
            ->selectRaw('journal_lines.ledger_account_id as id, sum(journal_lines.debit) as debit, sum(journal_lines.credit) as credit')
            ->get()->keyBy('id');

        $opening = $sums('<', $from);
        $period = $sums('>=', $from, $to.' 23:59:59');

        return LedgerAccount::orderBy('code')->get()->map(function ($account) use ($opening, $period) {
            $o = (float) ($opening[$account->id]->debit ?? 0) - (float) ($opening[$account->id]->credit ?? 0);
            $d = round((float) ($period[$account->id]->debit ?? 0), 2);
            $c = round((float) ($period[$account->id]->credit ?? 0), 2);
            $closing = round($o + $d - $c, 2);

            return [
                'id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'class' => $account->class,
                'opening_debit' => max(round($o, 2), 0), 'opening_credit' => max(-round($o, 2), 0),
                'debit' => $d, 'credit' => $c,
                'closing_debit' => max($closing, 0), 'closing_credit' => max(-$closing, 0),
            ];
        })->filter(fn ($r) => $r['opening_debit'] || $r['opening_credit'] || $r['debit'] || $r['credit'])->values();
    }

    /** @return array{opening: float, rows: Collection<int, array{line: JournalLine, balance: float}>, closing: float} */
    private function ledgerRows(LedgerAccount $account, string $from, string $to): array
    {
        $opening = (float) $account->lines()->whereHas('entry', fn ($q) => $q->whereDate('entry_date', '<', $from))
            ->selectRaw('coalesce(sum(debit), 0) - coalesce(sum(credit), 0) as balance')->value('balance');
        $running = round($opening, 2);

        $rows = $account->lines()->with(['entry.journal'])
            ->whereHas('entry', fn ($q) => $q->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to))
            ->get()->sortBy(fn ($l) => $l->entry->entry_date->format('Ymd').str_pad((string) $l->journal_entry_id, 10, '0', STR_PAD_LEFT))
            ->values()->map(function ($line) use (&$running) {
                $running = round($running + (float) $line->debit - (float) $line->credit, 2);

                return ['line' => $line, 'balance' => $running];
            });

        return ['opening' => round($opening, 2), 'rows' => $rows, 'closing' => $running];
    }

    /** @return array{0: string, 1: string} par défaut : depuis le début de l'année */
    private function period(Request $request): array
    {
        $tz = Format::timezone();
        $date = fn (string $key) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($key)) && strtotime((string) $request->query($key)) ? (string) $request->query($key) : null;
        $from = $date('from') ?? now($tz)->startOfYear()->toDateString();
        $to = $date('to') ?? now($tz)->toDateString();

        return $from <= $to ? [$from, $to] : [$to, $from];
    }
}
