<?php

namespace App\Http\Middleware;

use App\Actions\Tenants\SwitchTenantAction;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveWebTenant
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            $this->tenantContext->clear();

            return $next($request);
        }

        $sessionTenantId = $request->hasSession()
            ? $request->session()->get(SwitchTenantAction::SESSION_KEY)
            : null;

        if (is_numeric($sessionTenantId)) {
            $tenant = Tenant::query()->find((int) $sessionTenantId);

            if ($tenant instanceof Tenant && $user->canAccessTenant($tenant)) {
                $this->tenantContext->set($tenant);

                return $next($request);
            }
        }

        $fallbackTenant = $user->accessibleTenants()
            ->orderBy('tenants.id')
            ->first();

        if ($fallbackTenant instanceof Tenant) {
            $this->tenantContext->set($fallbackTenant);

            if ($request->hasSession()) {
                $request->session()->put(SwitchTenantAction::SESSION_KEY, $fallbackTenant->id);
            }
        } else {
            $this->tenantContext->clear();

            if ($request->hasSession()) {
                $request->session()->forget(SwitchTenantAction::SESSION_KEY);
            }
        }

        return $next($request);
    }
}
