<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Gate;

class SwitchTenantAction
{
    public const SESSION_KEY = 'active_tenant_id';

    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function execute(User $user, Tenant $tenant, ?Session $session = null): Tenant
    {
        Gate::forUser($user)->authorize('switch', $tenant);

        $this->tenantContext->set($tenant);
        $session?->put(self::SESSION_KEY, $tenant->id);

        return $tenant;
    }
}
