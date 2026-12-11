{{-- Ligne d'une écriture manuelle ($index, $line) --}}
<tr data-entry-line>
    <td>
        <select name="lines[{{ $index }}][ledger_account_id]" class="input" aria-label="Compte">
            <option value="">— Compte —</option>
            @foreach ($accounts as $account)
                <option value="{{ $account->id }}" @selected((string) ($line['ledger_account_id'] ?? '') === (string) $account->id)>{{ $account->code }} — {{ $account->name }}</option>
            @endforeach
        </select>
    </td>
    <td><input type="text" name="lines[{{ $index }}][label]" value="{{ $line['label'] ?? '' }}" class="input" maxlength="255" aria-label="Libellé de la ligne"></td>
    <td><input type="text" name="lines[{{ $index }}][debit]" value="{{ $line['debit'] ?? '' }}" class="input text-right" inputmode="decimal" data-entry-debit aria-label="Débit"></td>
    <td><input type="text" name="lines[{{ $index }}][credit]" value="{{ $line['credit'] ?? '' }}" class="input text-right" inputmode="decimal" data-entry-credit aria-label="Crédit"></td>
    <td><button type="button" class="btn btn-link btn-sm" data-remove-entry-line aria-label="Retirer la ligne">✕</button></td>
</tr>
