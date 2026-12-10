<?php

namespace App\Models\Concerns;

use App\Enums\CustomerType;
use App\Services\SequenceService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Comportement commun aux clients et aux fournisseurs : code automatique (CLI-00001 / FRN-00001),
 * recherche par nom, code, téléphone, e-mail ou NINEA.
 */
trait IsBusinessPartner
{
    public static function bootIsBusinessPartner(): void
    {
        static::creating(function ($partner) {
            if (blank($partner->code)) {
                $partner->code = static::nextCode($partner->company_id);
            }
        });
    }

    public static function nextCode(int $companyId): string
    {
        do {
            $code = app(SequenceService::class)->next($companyId, static::SEQUENCE);
        } while (static::withoutGlobalScope('company')->withTrashed()->where('company_id', $companyId)->where('code', $code)->exists());

        return $code;
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
        $query->where(fn (Builder $q) => $q
            ->where('name', 'like', $like)
            ->orWhere('code', 'like', $like)
            ->orWhere('phone', 'like', $like)
            ->orWhere('email', 'like', $like)
            ->orWhere('contact_name', 'like', $like)
            ->orWhere('tax_id', 'like', $like));
    }

    protected function partnerCasts(): array
    {
        return [
            'type' => CustomerType::class,
            'payment_terms' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Ligne d'adresse complète pour l'impression. */
    public function fullAddress(): string
    {
        return collect([$this->address, $this->city])->filter()->implode(', ');
    }
}
