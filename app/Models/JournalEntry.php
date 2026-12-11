<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Écriture comptable : équilibrée (débit = crédit) et immuable.
 * Une erreur se corrige par une contre-passation (écriture inverse), jamais par modification ou suppression.
 */
class JournalEntry extends Model
{
    use BelongsToCompany;

    protected $fillable = ['journal_id', 'number', 'entry_date', 'label', 'reference', 'source_type', 'source_id', 'reversed_entry_id', 'total', 'user_id'];

    protected function casts(): array
    {
        return ['entry_date' => 'date', 'total' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Une écriture comptable ne peut pas être modifiée : contre-passez-la.'));
        static::deleting(fn () => throw new LogicException('Une écriture comptable ne peut pas être supprimée : contre-passez-la.'));
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class)->orderBy('id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reversedEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'reversed_entry_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(JournalEntry::class, 'reversed_entry_id');
    }
}
