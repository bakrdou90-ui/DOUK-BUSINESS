<?php

namespace App\Actions\Finance;

use App\Exceptions\BusinessRuleException;
use App\Models\TreasuryAccount;
use App\Services\Accounting\AutoPosting;
use Illuminate\Support\Facades\DB;

class SaveTreasuryAccount
{
    public function __construct(private readonly AutoPosting $posting) {}

    public function create(array $data): TreasuryAccount
    {
        return DB::transaction(function () use ($data) {
            $account = TreasuryAccount::create($data);
            $this->posting->openingBalance($account);

            return $account;
        });
    }

    /** Devise et solde d'ouverture sont figés dès qu'une opération existe (sinon l'historique serait faussé). */
    public function update(TreasuryAccount $account, array $data): TreasuryAccount
    {
        if ($account->payments()->exists()) {
            if (strtoupper($data['currency']) !== $account->currency) {
                throw new BusinessRuleException('La devise d\'un compte ayant des opérations ne peut plus changer.', 'currency');
            }
            if (round((float) ($data['opening_balance'] ?? 0), 2) !== round((float) $account->opening_balance, 2)) {
                throw new BusinessRuleException('Le solde d\'ouverture d\'un compte ayant des opérations ne peut plus changer : saisissez une opération de régularisation.', 'opening_balance');
            }
        }
        if (! ($data['is_active'] ?? true) && $account->is_default) {
            throw new BusinessRuleException('Choisissez d\'abord un autre compte par défaut avant de désactiver celui-ci.', 'is_active');
        }

        return DB::transaction(function () use ($account, $data) {
            $account->update($data);
            // Solde d'ouverture modifié (compte sans opération) : nouvelle écriture d'ouverture
            if ($account->wasChanged(['opening_balance', 'opened_on', 'type', 'currency'])) {
                $this->posting->cancel($account);
                $this->posting->openingBalance($account);
            }

            return $account;
        });
    }
}
