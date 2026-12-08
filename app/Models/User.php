<?php

namespace App\Models;

use App\Enums\CompanyRole;
use App\Enums\Permission;
use App\Enums\UserStatus;
use App\Models\Concerns\RecordsActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, RecordsActivity, SoftDeletes;

    /**
     * Champs modifiables en masse. is_super_admin et status sont volontairement exclus :
     * ils ne doivent être modifiés que de façon explicite.
     */
    /** Champs techniques non journalisés. */
    protected array $auditExclude = ['last_login_at', 'last_login_ip', 'current_company_id', 'email_verified_at'];

    /** @var array<int, CompanyRole|null> */
    private array $roleCache = [];

    protected $attributes = [
        'status' => 'active',
        'is_super_admin' => false,
        'locale' => 'fr',
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'is_super_admin' => 'boolean',
        ];
    }

    public function loginActivities(): HasMany
    {
        return $this->hasMany(LoginActivity::class);
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class)
            ->using(CompanyMembership::class)
            ->withPivot(['id', 'role', 'is_active'])
            ->withTimestamps();
    }

    /**
     * Entreprises auxquelles l'utilisateur a accès (actives, adhésion active).
     * Le super administrateur a accès à toutes les entreprises actives.
     */
    public function accessibleCompanies()
    {
        if ($this->isSuperAdmin()) {
            return Company::query()->where('is_active', true)->orderBy('name');
        }

        return $this->companies()
            ->where('companies.is_active', true)
            ->wherePivot('is_active', true)
            ->orderBy('name');
    }

    public function currentCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'current_company_id');
    }

    public function canAccessCompany(?Company $company): bool
    {
        if (! $company || ! $company->is_active) {
            return false;
        }

        return $this->isSuperAdmin() || $this->roleIn($company) !== null;
    }

    /**
     * Rôle actif de l'utilisateur dans l'entreprise, ou null s'il n'en est pas membre.
     */
    public function roleIn(Company $company): ?CompanyRole
    {
        $cache = $this->roleCache;
        if (array_key_exists($company->id, $cache)) {
            return $cache[$company->id];
        }

        $membership = CompanyMembership::query()
            ->where('company_id', $company->id)
            ->where('user_id', $this->id)
            ->where('is_active', true)
            ->first();

        return $this->roleCache[$company->id] = $membership?->role;
    }

    public function hasPermission(Permission $permission, ?Company $company): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $company !== null && (bool) $this->roleIn($company)?->can($permission);
    }

    public function switchCompany(Company $company): bool
    {
        if (! $this->canAccessCompany($company)) {
            return false;
        }

        $this->forceFill(['current_company_id' => $company->id])->saveQuietly();
        $this->setRelation('currentCompany', $company);

        return true;
    }

    public function isActive(): bool
    {
        return ($this->status ?? UserStatus::Active)->canLogin();
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }
}
