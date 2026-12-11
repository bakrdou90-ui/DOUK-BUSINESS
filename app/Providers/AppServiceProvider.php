<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\CurrentCompany;
use App\View\Composers\AppLayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentCompany::class);
    }

    public function boot(): void
    {
        // En développement : signale les requêtes N+1 et les champs ignorés en assignation de masse.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        View::composer('layouts.app', AppLayoutComposer::class);

        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        // Politique de mot de passe : 8 caractères minimum, plus stricte en production.
        Password::defaults(function () {
            $rule = Password::min(8)->letters()->numbers();

            return $this->app->isProduction()
                ? $rule->mixedCase()->symbols()->uncompromised()
                : $rule;
        });

        // Le super administrateur a accès à tout.
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);
        Gate::define('manage-backups', fn (User $user) => false); // réservé au super administrateur (Gate::before)

        // Une « gate » par permission, évaluée dans l'entreprise active : @can('products.manage')
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission, app(CurrentCompany::class)->get()));
        }

        // Un membre n'est trouvable que dans l'entreprise active.
        Route::bind('member', fn (string $id) => CompanyMembership::where('company_id', app(CurrentCompany::class)->id())->findOrFail($id));

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
