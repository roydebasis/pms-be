<?php

namespace App\Providers;

use App\Models\Expense;
use App\Models\OrganizationRenter;
use App\Models\Payment;
use App\Models\PlatformAdmin;
use App\Models\Unit;
use App\Models\User;
use App\Modules\Audit\AuditRecorder;
use App\Modules\Billing\SslCommerzGateway;
use App\Modules\Billing\StripePaymentGateway;
use App\Shared\Authorization\PlatformAbilities;
use App\Shared\Contracts\PaymentGateway;
use App\Shared\Contracts\SessionPaymentGateway;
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

        $this->app->bind(
            SessionPaymentGateway::class,
            SslCommerzGateway::class,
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
        Gate::define('audit.view', fn (User $user): bool => $user->hasPermissionTo('audit.view', 'web'));

        // F-29: model changes on audited aggregates go to the append-only trail.
        foreach ([Expense::class, Unit::class, OrganizationRenter::class, Payment::class] as $modelClass) {
            foreach (['created', 'updated', 'deleted'] as $action) {
                $modelClass::{$action}(function (Model $model) use ($action): void {
                    app(AuditRecorder::class)->recordModel($model, $action);
                });
            }
        }
    }
}
