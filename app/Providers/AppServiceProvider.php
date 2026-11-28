<?php

namespace App\Providers;

use App\Models\PlatformAdmin;
use App\Models\User;
use App\Modules\Billing\StripePaymentGateway;
use App\Shared\Authorization\PlatformAbilities;
use App\Shared\Contracts\PaymentGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            PaymentGateway::class,
            StripePaymentGateway::class,
        );
    }

    public function boot(): void
    {
        // F-23: surface N+1 relationships in development and tests, not in production.
        Model::preventLazyLoading(! app()->isProduction());

        // DQ-02: platform powers are explicit abilities on a separate identity.
        // There is no Gate::before bypass and no users.is_platform_admin flag.
        foreach (PlatformAbilities::all() as $ability) {
            Gate::define($ability, fn ($user): bool => $user instanceof PlatformAdmin
                && $user->hasPlatformAbility($ability));
        }

        // F-25: reports are gated by permissions, not by a report model.
        Gate::define('reports.view', fn (User $user): bool => $user->hasPermissionTo('reports.view', 'web'));
        Gate::define('reports.export', fn (User $user): bool => $user->hasPermissionTo('reports.export', 'web'));
    }
}
