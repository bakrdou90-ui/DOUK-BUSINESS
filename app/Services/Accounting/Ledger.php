<?php

namespace App\Services\Accounting;

use App\Enums\JournalType;
use App\Enums\SequenceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Company;
use App\Models\Journal;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\TransactionCategory;
use App\Services\SequenceService;
use App\Support\Syscohada;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Écriture dans le grand livre : plan comptable et journaux créés à la première utilisation,
 * contrôle de l'équilibre, numérotation, contre-passation.
 */
class Ledger
{
    /** @var array<int, array<string, int>> company_id => [code => id] */
    private array $accounts = [];

    public function __construct(private readonly SequenceService $sequences) {}

    /** Plan comptable SYSCOHADA et journaux de l'entreprise (ajoute seulement ce qui manque). */
    public function setUp(Company|int $company): void
    {
        $companyId = $company instanceof Company ? $company->id : $company;
        $now = now();

        $existing = LedgerAccount::withoutGlobalScope('company')->where('company_id', $companyId)->pluck('code')->all();
        $missing = array_diff(array_map('strval', array_keys(Syscohada::ACCOUNTS)), $existing);
        if ($missing) {
            DB::table('ledger_accounts')->insertOrIgnore(array_map(fn ($code) => [
                'company_id' => $companyId, 'code' => $code, 'name' => Syscohada::ACCOUNTS[$code],
                'class' => Syscohada::accountClass($code), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ], array_values($missing)));
        }

        $journals = Journal::withoutGlobalScope('company')->where('company_id', $companyId)->pluck('code')->all();
        foreach (JournalType::cases() as $type) {
            if (! in_array($type->value, $journals, true)) {
                DB::table('journals')->insertOrIgnore(['company_id' => $companyId, 'code' => $type->value, 'name' => $type->label(), 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // Compte par défaut des catégories de recettes / dépenses
        foreach (TransactionCategory::withoutGlobalScope('company')->where('company_id', $companyId)->whereNull('ledger_code')->get() as $category) {
            DB::table('transaction_categories')->where('id', $category->id)->update([
                'ledger_code' => Syscohada::CATEGORY_ACCOUNTS[$category->name] ?? ($category->direction === 'in' ? Syscohada::MISC_INCOME : Syscohada::MISC_EXPENSE),
            ]);
        }

        unset($this->accounts[$companyId]);
        $this->ready[$companyId] = true;
    }

    public function accountId(int $companyId, string $code): int
    {
        if (! isset($this->accounts[$companyId][$code])) {
            $this->setUpOnce($companyId);
            $this->accounts[$companyId] = LedgerAccount::withoutGlobalScope('company')->where('company_id', $companyId)->pluck('id', 'code')->all();
        }

        return $this->accounts[$companyId][$code]
            ?? throw new BusinessRuleException("Le compte {$code} n'existe pas dans le plan comptable.");
    }

    /**
     * @param  list<array{account?: string, account_id?: int, debit?: float, credit?: float, label?: ?string, customer_id?: ?int, supplier_id?: ?int}>  $lines
     */
    public function post(int $companyId, JournalType|string $journal, string $date, string $label, array $lines, ?Model $source = null, ?string $reference = null, ?int $reversedEntryId = null): JournalEntry
    {
        // Les lignes nulles sont ignorées ; débit et crédit d'une même ligne sont compensés.
        $lines = array_values(array_filter(array_map(function ($line) {
            $net = round((float) ($line['debit'] ?? 0) - (float) ($line['credit'] ?? 0), 2);

            return [...$line, 'debit' => max($net, 0), 'credit' => max(-$net, 0)];
        }, $lines), fn ($line) => $line['debit'] > 0 || $line['credit'] > 0));

        $debit = round(array_sum(array_column($lines, 'debit')), 2);
        $credit = round(array_sum(array_column($lines, 'credit')), 2);
        if (count($lines) < 2 || abs($debit - $credit) > 0.004) {
            throw new BusinessRuleException(sprintf('Écriture déséquilibrée : débit %s, crédit %s.', number_format($debit, 2, ',', ' '), number_format($credit, 2, ',', ' ')), 'lines');
        }

        return DB::transaction(function () use ($companyId, $journal, $date, $label, $lines, $source, $reference, $reversedEntryId, $debit) {
            $code = $journal instanceof JournalType ? $journal->value : $journal;
            $this->setUpOnce($companyId);
            $journalId = Journal::withoutGlobalScope('company')->where('company_id', $companyId)->where('code', $code)->value('id')
                ?? throw new BusinessRuleException("Journal {$code} introuvable.");

            $entry = (new JournalEntry)->forceFill([
                'company_id' => $companyId,
                'journal_id' => $journalId,
                'number' => $this->sequences->next($companyId, SequenceType::JournalEntry, new \DateTimeImmutable($date)),
                'entry_date' => $date,
                'label' => mb_substr($label, 0, 255),
                'reference' => $reference,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'reversed_entry_id' => $reversedEntryId,
                'total' => $debit,
                'user_id' => auth()->id(),
            ]);
            $entry->save();

            foreach ($lines as $line) {
                $entry->lines()->create([
                    'ledger_account_id' => $line['account_id'] ?? $this->accountId($companyId, (string) $line['account']),
                    'label' => isset($line['label']) ? mb_substr((string) $line['label'], 0, 255) : null,
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'customer_id' => $line['customer_id'] ?? null,
                    'supplier_id' => $line['supplier_id'] ?? null,
                ]);
            }

            return $entry;
        });
    }

    /** Contre-passation : écriture inverse datée du jour (ou de la date donnée). */
    public function reverse(JournalEntry $entry, ?string $date = null, ?string $label = null): JournalEntry
    {
        if (JournalEntry::withoutGlobalScope('company')->where('reversed_entry_id', $entry->id)->exists()) {
            throw new BusinessRuleException("L'écriture {$entry->number} est déjà contre-passée.");
        }
        if ($entry->reversed_entry_id) {
            throw new BusinessRuleException('Une contre-passation ne se contre-passe pas : saisissez une nouvelle écriture.');
        }
        $entry->loadMissing(['lines', 'journal']);

        return $this->post($entry->company_id, $entry->journal->code, $date ?? now()->toDateString(), $label ?? "Annulation de l'écriture {$entry->number}",
            $entry->lines->map(fn ($l) => [
                'account_id' => $l->ledger_account_id, 'debit' => (float) $l->credit, 'credit' => (float) $l->debit,
                'label' => $l->label, 'customer_id' => $l->customer_id, 'supplier_id' => $l->supplier_id,
            ])->all(), $entry->source_type ? $entry->source : null, $entry->reference, $entry->id);
    }

    /** @var array<int, true> */
    private array $ready = [];

    private function setUpOnce(int $companyId): void
    {
        if (! isset($this->ready[$companyId])) {
            $this->setUp($companyId);
        }
    }
}
