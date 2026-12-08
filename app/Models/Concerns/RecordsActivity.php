<?php

namespace App\Models\Concerns;

use App\Services\ActivityLogger;

/**
 * Enregistre automatiquement les créations, modifications et suppressions dans le journal d'audit.
 *
 * Le modèle peut définir :
 * - protected array $auditExclude = ['champ']  champs à ne pas journaliser ;
 * - public function auditLabel(): string        libellé lisible (par défaut : name).
 */
trait RecordsActivity
{
    public static function bootRecordsActivity(): void
    {
        static::created(fn ($model) => app(ActivityLogger::class)->record($model, 'created'));
        static::updated(fn ($model) => app(ActivityLogger::class)->record($model, 'updated'));
        static::deleted(fn ($model) => app(ActivityLogger::class)->record($model, 'deleted'));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($model) => app(ActivityLogger::class)->record($model, 'restored'));
        }
    }

    public function auditExclude(): array
    {
        return array_merge(
            ['created_at', 'updated_at', 'password', 'remember_token'],
            property_exists($this, 'auditExclude') ? $this->auditExclude : [],
        );
    }

    public function auditLabel(): string
    {
        return (string) ($this->name ?? '#'.$this->getKey());
    }
}
