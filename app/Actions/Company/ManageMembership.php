<?php

namespace App\Actions\Company;

use App\Enums\CompanyRole;
use App\Exceptions\BusinessRuleException;
use App\Models\CompanyMembership;
use App\Models\User;

/**
 * Modification et retrait d'un membre, avec les règles de protection :
 * - l'entreprise garde toujours au moins un propriétaire actif ;
 * - seul un propriétaire (ou le super administrateur) modifie un propriétaire ;
 * - on ne peut ni se désactiver ni se retirer soi-même.
 */
class ManageMembership
{
    public function update(CompanyMembership $member, User $actor, CompanyRole $role, bool $active): CompanyMembership
    {
        $this->guardOwner($member, $actor);

        if ($member->role === CompanyRole::Owner && ($role !== CompanyRole::Owner || ! $active) && $this->activeOwners($member) <= 1) {
            throw new BusinessRuleException('L\'entreprise doit conserver au moins un propriétaire actif.', 'role');
        }
        if ($member->user_id === $actor->id && ! $active) {
            throw new BusinessRuleException('Vous ne pouvez pas désactiver votre propre accès.', 'is_active');
        }

        $member->role = $role;
        $member->is_active = $active;
        $member->save();

        return $member;
    }

    public function remove(CompanyMembership $member, User $actor): void
    {
        $this->guardOwner($member, $actor);

        if ($member->user_id === $actor->id) {
            throw new BusinessRuleException('Vous ne pouvez pas vous retirer vous-même de l\'entreprise.');
        }
        if ($member->role === CompanyRole::Owner && $this->activeOwners($member) <= 1) {
            throw new BusinessRuleException('Impossible de retirer le dernier propriétaire.');
        }

        $member->delete();
        User::whereKey($member->user_id)->where('current_company_id', $member->company_id)->update(['current_company_id' => null]);
    }

    private function guardOwner(CompanyMembership $member, User $actor): void
    {
        $actorRole = CompanyMembership::where('company_id', $member->company_id)->where('user_id', $actor->id)->first()?->role;

        if ($member->role === CompanyRole::Owner && ! $actor->isSuperAdmin() && $actorRole !== CompanyRole::Owner) {
            abort(403, 'Seul un propriétaire peut modifier un autre propriétaire.');
        }
    }

    private function activeOwners(CompanyMembership $member): int
    {
        return CompanyMembership::where('company_id', $member->company_id)
            ->where('role', CompanyRole::Owner->value)
            ->where('is_active', true)
            ->count();
    }
}
