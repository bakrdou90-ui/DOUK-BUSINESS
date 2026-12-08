<?php

namespace App\Services;

use App\Enums\SequenceType;
use App\Models\Company;
use Illuminate\Support\Facades\DB;

/**
 * Numérotation sans doublon, même avec plusieurs utilisateurs simultanés :
 * la ligne du compteur est verrouillée (SELECT … FOR UPDATE) pendant l'incrément.
 */
class SequenceService
{
    public function next(Company|int $company, SequenceType $type, ?\DateTimeInterface $date = null): string
    {
        $companyId = $company instanceof Company ? $company->id : $company;
        $date ??= now();
        $period = $type->resetsYearly() ? $date->format('Y') : '';

        $number = DB::transaction(function () use ($companyId, $type, $period) {
            $row = DB::table('document_sequences')
                ->where(['company_id' => $companyId, 'type' => $type->value, 'period' => $period])
                ->lockForUpdate()
                ->first();

            if (! $row) {
                DB::table('document_sequences')->insertOrIgnore([
                    'company_id' => $companyId, 'type' => $type->value, 'period' => $period,
                    'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $row = DB::table('document_sequences')
                    ->where(['company_id' => $companyId, 'type' => $type->value, 'period' => $period])
                    ->lockForUpdate()
                    ->first();
            }

            $next = $row->last_number + 1;
            DB::table('document_sequences')->where('id', $row->id)->update(['last_number' => $next, 'updated_at' => now()]);

            return $next;
        });

        return $type->format($number, $period);
    }

    /**
     * Aligne un compteur sur une valeur minimale (reprise de données existantes).
     */
    public function ensureAtLeast(Company|int $company, SequenceType $type, int $value, string $period = ''): void
    {
        $companyId = $company instanceof Company ? $company->id : $company;

        DB::table('document_sequences')->insertOrIgnore([
            'company_id' => $companyId, 'type' => $type->value, 'period' => $period,
            'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('document_sequences')
            ->where(['company_id' => $companyId, 'type' => $type->value, 'period' => $period])
            ->where('last_number', '<', $value)
            ->update(['last_number' => $value, 'updated_at' => now()]);
    }
}
