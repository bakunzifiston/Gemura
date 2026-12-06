<?php

namespace App\Providers;

use App\Auth\GemuraUserProvider;
use App\Authorization\ActiveAccountContext;
use App\Authorization\PermissionCatalog;
use App\Authorization\PermissionService;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Request-scoped: memoised permissions and the active account never outlive a request.
        $this->app->scoped(PermissionCatalog::class);
        $this->app->scoped(PermissionService::class);
        $this->app->scoped(ActiveAccountContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // N+1 guard: lazy loading is an error everywhere except production (where it only costs time).
        Model::preventLazyLoading(! $this->app->isProduction());

        Auth::provider('gemura', fn ($app, array $config) => new GemuraUserProvider($app['hash'], $config['model']));

        // App\Listeners\RecordAuthActivity and App\Policies\* are discovered automatically.
        // There is deliberately no Gate::before: nobody bypasses policies.

        foreach (app(PermissionCatalog::class)->platformCodes() as $code) {
            Gate::define($code, fn (User $user) => app(PermissionService::class)->platformCan($user, $code));
        }

        // account.can: does the user hold the given permission code in the ACTIVE account? (menus, exports)
        Gate::define('account.can', function (User $user, string $code) {
            $context = app(ActiveAccountContext::class);

            return ! $context->isSupport() && $context->accountId() !== null && app(PermissionService::class)->can($user, $code, $context->accountId());
        });

        Gate::define('account.members.assign_roles', function (User $user) {
            $context = app(ActiveAccountContext::class);

            return ! $context->isSupport()
                && $context->accountId() !== null
                && app(PermissionService::class)->can($user, 'members.assign_roles', $context->accountId());
        });
    }
}
