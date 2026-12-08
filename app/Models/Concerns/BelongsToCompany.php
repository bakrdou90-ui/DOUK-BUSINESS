<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isole automatiquement les données par entreprise :
 * - toutes les requêtes sont filtrées sur l'entreprise active ;
 * - company_id est rempli automatiquement à la création.
 * Pour une requête sans filtre (super administrateur, tâches système) : Model::withoutGlobalScope('company').
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            $companyId = app(CurrentCompany::class)->id();

            if ($companyId !== null) {
                $query->where($query->getModel()->qualifyColumn('company_id'), $companyId);
            }
        });

        static::creating(function ($model) {
            if (! $model->company_id && $model->requiresCompany()) {
                $companyId = app(CurrentCompany::class)->id();
                abort_if($companyId === null, 500, 'Aucune entreprise active pour créer cet enregistrement.');
                $model->company_id = $companyId;
            }
        });
    }

    /** Un modèle peut accepter l'absence d'entreprise (ex. journal des événements de plateforme). */
    public function requiresCompany(): bool
    {
        return true;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
