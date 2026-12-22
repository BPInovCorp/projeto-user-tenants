<?php

namespace App\Providers;

use App\Enums\TenantPermission;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\TenantPolicy;
use App\Services\Subscriptions\TenantQuotaService;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->scoped(TenantQuotaService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::policy(Tenant::class, TenantPolicy::class);

        Gate::define('access-feature', static function (User $user, string $feature): Response {
            $quotaService = app(TenantQuotaService::class);
            $tenant = app(TenantContext::class)->get();

            if (! $tenant instanceof Tenant || ! $user->canAccessTenant($tenant)) {
                return Response::deny('Não tem acesso ao tenant ativo.');
            }

            if (! $quotaService->hasFeature($feature, $tenant)) {
                return Response::deny('Esta funcionalidade requer um plano superior.');
            }

            return Response::allow();
        });

        Gate::define('add-tenant-member', static function (User $user): Response {
            $quotaService = app(TenantQuotaService::class);
            $tenant = app(TenantContext::class)->get();

            if (! $tenant instanceof Tenant || ! $user->canAccessTenant($tenant)) {
                return Response::deny('Não tem acesso ao tenant ativo.');
            }

            if (! $tenant->isOwnedBy($user) && ! $user->hasTenantPermission($tenant, TenantPermission::MembersManage)) {
                return Response::deny('Não tem autorização para gerir membros deste tenant.');
            }

            if (! $quotaService->canAddUser($tenant)) {
                return Response::deny('Atingiu o limite máximo de utilizadores permitidos pelo seu plano.');
            }

            return Response::allow();
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
