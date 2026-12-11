<?php

namespace App\Http\Controllers\Accounting;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\ManualEntryRequest;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Services\Accounting\Ledger;
use App\Support\Csv;
use App\Support\CurrentCompany;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Journaux comptables : consultation des écritures, saisie manuelle (OD), contre-passation.
 */
class EntryController extends Controller
{
    private function query(Request $request): Builder
    {
        $term = trim((string) $request->query('q'));

        return JournalEntry::with(['journal', 'lines.account'])
            ->when($request->query('journal'), fn ($q, $code) => $q->whereHas('journal', fn ($j) => $j->where('code', $code)))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', "%{$term}%")
                ->orWhere('label', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%")))
            ->when($this->date($request, 'from'), fn ($q, $d) => $q->whereDate('entry_date', '>=', $d))
            ->when($this->date($request, 'to'), fn ($q, $d) => $q->whereDate('entry_date', '<=', $d))
            ->latest('entry_date')->latest('id');
    }

    public function index(Request $request, Ledger $ledger): View
    {
        $this->authorize('viewAny', JournalEntry::class);
        $ledger->setUp(app(CurrentCompany::class)->id());

        return view('accounting.entries.index', [
            'entries' => $this->query($request)->paginate($this->perPage($request))->withQueryString(),
            'journals' => Journal::orderBy('code')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', JournalEntry::class);
        $entries = $this->query($request)->reorder()->orderBy('entry_date')->orderBy('id')->lazy(200);

        return Csv::download('journal-'.now()->format('Y-m-d').'.csv',
            ['Journal', 'Date', 'N° écriture', 'Compte', 'Intitulé du compte', 'Libellé', 'Référence', 'Débit', 'Crédit'],
            (function () use ($entries) {
                foreach ($entries as $entry) {
                    foreach ($entry->lines as $line) {
                        yield [$entry->journal->code, $entry->entry_date->format('d/m/Y'), $entry->number, $line->account->code, $line->account->name,
                            $line->label ?: $entry->label, $entry->reference, (float) $line->debit, (float) $line->credit];
                    }
                }
            })());
    }

    public function show(JournalEntry $entry): View
    {
        $this->authorize('view', $entry);

        return view('accounting.entries.show', ['entry' => $entry->load(['journal', 'lines.account', 'lines.customer', 'lines.supplier', 'user', 'reversedEntry', 'reversal', 'source'])]);
    }

    public function create(Ledger $ledger): View
    {
        $this->authorize('create', JournalEntry::class);
        $ledger->setUp(app(CurrentCompany::class)->id());

        return view('accounting.entries.form', [
            'journals' => Journal::orderBy('code')->pluck('name', 'code')->all(),
            'accounts' => LedgerAccount::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'today' => now(Format::timezone())->toDateString(),
        ]);
    }

    public function store(ManualEntryRequest $request, Ledger $ledger): RedirectResponse
    {
        $data = $request->validated();
        $entry = $ledger->post(app(CurrentCompany::class)->id(), $data['journal'], $data['entry_date'], $data['label'],
            collect($data['lines'])->map(fn ($l) => [
                'account_id' => (int) $l['ledger_account_id'], 'debit' => (float) ($l['debit'] ?? 0), 'credit' => (float) ($l['credit'] ?? 0),
                'label' => $l['label'] ?? null,
            ])->all(), null, $data['reference'] ?? null);

        return redirect()->route('accounting.entries.show', $entry)->with('status', "Écriture {$entry->number} enregistrée.");
    }

    /** Seules les écritures saisies à la main se contre-passent ici ; les autres s'annulent par leur document. */
    public function reverse(JournalEntry $entry, Ledger $ledger): RedirectResponse
    {
        $this->authorize('create', JournalEntry::class);
        $this->authorize('view', $entry);
        if ($entry->source_type) {
            throw new BusinessRuleException('Cette écriture provient d\'un document : annulez le document (facture, règlement, bulletin) pour la contre-passer.');
        }
        $reversal = $ledger->reverse($entry);

        return redirect()->route('accounting.entries.show', $reversal)->with('status', "Écriture {$entry->number} contre-passée.");
    }

    private function date(Request $request, string $key): ?string
    {
        $value = (string) $request->query($key);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) ? $value : null;
    }
}
