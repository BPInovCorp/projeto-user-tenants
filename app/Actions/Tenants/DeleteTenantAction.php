<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class DeleteTenantAction
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function execute(User $user, Tenant $tenant, ?Session $session = null): ?Tenant
    {
        Gate::forUser($user)->authorize('delete', $tenant);

        $wasActiveInContext = $this->tenantContext->id() === $tenant->id;
        $sessionTenantId = $session?->get(SwitchTenantAction::SESSION_KEY);
        $wasActiveInSession = is_numeric($sessionTenantId) && (int) $sessionTenantId === $tenant->id;

        DB::transaction(static function () use ($tenant): void {
            $tenant->update([
                'is_active' => false,
                'slug' => Str::limit($tenant->slug, 200, '').'-deleted-'.$tenant->id,
            ]);

            $tenant->delete();
        });

        if (! $wasActiveInContext && ! $wasActiveInSession) {
            return $this->tenantContext->get();
        }

        $nextTenant = $user->accessibleTenants()
            ->orderBy('tenants.id')
            ->first();

        if ($nextTenant instanceof Tenant) {
            $this->tenantContext->set($nextTenant);
            $session?->put(SwitchTenantAction::SESSION_KEY, $nextTenant->id);

            return $nextTenant;
        }

        $this->tenantContext->clear();
        $session?->forget(SwitchTenantAction::SESSION_KEY);

        return null;
    }
}
