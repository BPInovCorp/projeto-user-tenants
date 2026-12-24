<?php

namespace App\Http\Controllers\Tenants;

use App\Actions\Tenants\CreateTenantAction;
use App\Actions\Tenants\DeleteTenantAction;
use App\Actions\Tenants\SwitchTenantAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\StoreTenantRequest;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\TenantSetting;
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
        protected DeleteTenantAction $deleteTenantAction,
        protected SwitchTenantAction $switchTenantAction,
        protected TenantContext $tenantContext,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $activeTenantId = $this->tenantContext->id();

        $accessibleTenants = $user->accessibleTenants()
            ->with(['owner:id,name,email'])
            ->get();

        $settingsByTenant = TenantSetting::withoutGlobalScope(TenantScope::class)
            ->whereIn('tenant_id', $accessibleTenants->pluck('id')->all())
            ->get()
            ->keyBy('tenant_id');

        $tenants = $accessibleTenants
            ->map(static function (Tenant $tenant) use ($user, $activeTenantId, $settingsByTenant): array {
                $membership = $user->membershipForTenant($tenant);
                $setting = $settingsByTenant->get($tenant->id);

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
                    'setting' => $setting instanceof TenantSetting ? [
                        'timezone' => $setting->timezone,
                        'locale' => $setting->locale,
                        'date_format' => $setting->date_format,
                        'theme' => $setting->theme,
                        'logo_path' => $setting->logo_path,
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

        return redirect()->route('onboarding.wizard.show')
            ->with('success', 'Tenant '.$tenant->name.' criado com sucesso. Vamos concluir a configuração inicial.');
    }

    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $this->deleteTenantAction->execute($user, $tenant, $request->session());

        return redirect()->route('tenants.index')
            ->with('success', 'Tenant eliminado com sucesso.');
    }
}
