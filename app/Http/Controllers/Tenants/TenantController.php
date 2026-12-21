<?php

namespace App\Http\Controllers\Tenants;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\StoreTenantRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TenantController extends Controller
{
    public function __construct(
        protected CreateTenantAction $createTenantAction,
        protected SwitchTenantAction $switchTenantAction,
        protected TenantContext $tenantContext,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $activeTenantId = $this->tenantContext->id();

        $tenants = $user->accessibleTenants()
            ->with(['setting', 'owner:id,name,email'])
            ->get()
            ->map(static function (Tenant $tenant) use ($user, $activeTenantId): array {
                $membership = $user->membershipForTenant($tenant);

                return [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                    'is_active' => $tenant->is_active,
                    'is_owner' => $tenant->isOwnedBy($user),
                    'is_current' => $tenant->id === $activeTenantId,
                    'role' => $membership?->role->value,
                    'role_label' => $membership?->role->label(),
                    'permissions' => $membership?->effectivePermissions() ?? [],
                    'owner' => [
                        'id' => $tenant->owner_id,
                        'name' => $tenant->owner?->name,
                        'email' => $tenant->owner?->email,
                    ],
                    'setting' => $tenant->setting ? [
                        'timezone' => $tenant->setting->timezone,
                        'locale' => $tenant->setting->locale,
                        'date_format' => $tenant->setting->date_format,
                        'theme' => $tenant->setting->theme,
                    ] : null,
                ];
            });

        return Inertia::render('tenants/Index', [
            'tenants' => $tenants,
            'canCreate' => $user->can_create_tenants,
        ]);
    }

    public function store(StoreTenantRequest $request): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $validated = $request->validated();

        $name = (string) $validated['name'];
        $slug = isset($validated['slug']) && is_string($validated['slug']) ? $validated['slug'] : null;

        $settings = array_filter([
            'timezone' => $validated['timezone'] ?? null,
            'locale' => $validated['locale'] ?? null,
            'date_format' => $validated['date_format'] ?? null,
            'theme' => $validated['theme'] ?? null,
            'notifications_enabled' => $validated['notifications_enabled'] ?? null,
        ], static fn ($value): bool => $value !== null);

        $tenant = $this->createTenantAction->execute($user, $name, $slug, $settings);

        $this->switchTenantAction->execute($user, $tenant, $request->session());

        return redirect()->route('tenants.index')
            ->with('success', 'Tenant '.$tenant->name.' criado com sucesso.');
    }
}
