<?php

namespace App\Models;

use App\Enums\CompanyRole;
use App\Models\Concerns\RecordsActivity;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, RecordsActivity, SoftDeletes;

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'name', 'legal_name', 'tax_id', 'registration_number', 'email', 'phone',
        'address', 'city', 'country', 'currency', 'timezone', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Company $company) {
            $company->slug ??= static::uniqueSlug($company->name);
            $company->currency ??= config('douk.default_currency');
            $company->timezone ??= config('douk.default_timezone');
        });

        // Chaque nouvelle entreprise reçoit un dépôt principal, une caisse et les catégories de dépenses usuelles.
        static::created(function (Company $company) {
            Warehouse::create([
                'company_id' => $company->id,
                'name' => 'Dépôt principal',
                'code' => 'PRINC',
                'is_default' => true,
            ]);
            static::createTreasuryDefaults($company);
        });
    }

    /** Caisse principale et catégories de recettes / dépenses (uniquement si l'entreprise n'en a pas). */
    public static function createTreasuryDefaults(Company $company): void
    {
        if (! TreasuryAccount::withoutGlobalScope('company')->where('company_id', $company->id)->exists()) {
            (new TreasuryAccount)->forceFill([
                'company_id' => $company->id, 'name' => 'Caisse principale', 'type' => 'cash',
                'currency' => $company->currency, 'is_default' => true,
            ])->save();
        }
        if (! TransactionCategory::withoutGlobalScope('company')->where('company_id', $company->id)->exists()) {
            foreach (TreasuryAccount::DEFAULT_CATEGORIES as $direction => $names) {
                foreach ($names as $name) {
                    (new TransactionCategory)->forceFill(['company_id' => $company->id, 'direction' => $direction, 'name' => $name])->save();
                }
            }
        }
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'entreprise';
        $slug = $base;
        $i = 2;
        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(CompanyMembership::class)
            ->withPivot(['id', 'role', 'is_active'])
            ->withTimestamps();
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }

    public function addMember(User $user, CompanyRole $role): void
    {
        $this->users()->syncWithoutDetaching([$user->id => ['role' => $role->value, 'is_active' => true]]);

        if (! $user->current_company_id) {
            $user->forceFill(['current_company_id' => $this->id])->saveQuietly();
        }
    }

    public function owners(): BelongsToMany
    {
        return $this->users()->wherePivot('role', CompanyRole::Owner->value);
    }
}
