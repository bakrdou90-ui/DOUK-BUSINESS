<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * Base des politiques d'accès pour les données d'une entreprise.
 * Chaque politique fille déclare simplement la permission de lecture et celle d'écriture.
 * Vérifie aussi que l'enregistrement appartient bien à l'entreprise active (défense en profondeur).
 * Le super administrateur passe avant (Gate::before).
 */
abstract class CompanyResourcePolicy
{
    abstract protected function viewPermission(): Permission;

    abstract protected function managePermission(): Permission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, $this->viewPermission());
    }

    public function view(User $user, Model $model): bool
    {
        return $this->sameCompany($model) && $this->allows($user, $this->viewPermission());
    }

    public function create(User $user): bool
    {
        return $this->allows($user, $this->managePermission());
    }

    public function update(User $user, Model $model): bool
    {
        return $this->sameCompany($model) && $this->allows($user, $this->managePermission());
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }

    protected function allows(User $user, Permission $permission): bool
    {
        return $user->hasPermission($permission, app(CurrentCompany::class)->get());
    }

    protected function sameCompany(Model $model): bool
    {
        return (int) $model->getAttribute('company_id') === app(CurrentCompany::class)->id();
    }
}
