<?php

namespace App\Http\Controllers\Api\Tenants;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurrentTenantApiController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $tenant = $this->tenantContext->get();
        $user = $request->user();

        assert($tenant instanceof Tenant);
        assert($user instanceof User);

        $membership = $tenant->membershipFor($user);

        return response()->json([
            'id' => $tenant->id,
            'name' => $tenant->name,
            'slug' => $tenant->slug,
            'is_active' => $tenant->is_active,
            'is_owner' => $tenant->isOwnedBy($user),
            'role' => $membership?->role->value,
            'role_label' => $membership?->role->label(),
            'permissions' => $membership?->effectivePermissions() ?? [],
            'settings' => $tenant->setting ? [
                'timezone' => $tenant->setting->timezone,
                'locale' => $tenant->setting->locale,
                'date_format' => $tenant->setting->date_format,
                'theme' => $tenant->setting->theme,
                'notifications_enabled' => $tenant->setting->notifications_enabled,
            ] : null,
        ]);
    }
}
