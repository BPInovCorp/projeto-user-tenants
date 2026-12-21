<?php

namespace App\Http\Controllers\Api\Tenants;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\UpdateTenantSettingRequest;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TenantSettingApiController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        $setting = TenantSetting::query()->firstOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'timezone' => 'Europe/Lisbon',
                'locale' => 'pt_PT',
                'date_format' => 'd/m/Y',
                'theme' => 'system',
                'notifications_enabled' => true,
            ],
        );

        return response()->json([
            'id' => $setting->id,
            'tenant_id' => $setting->tenant_id,
            'timezone' => $setting->timezone,
            'locale' => $setting->locale,
            'date_format' => $setting->date_format,
            'theme' => $setting->theme,
            'notifications_enabled' => $setting->notifications_enabled,
            'preferences' => $setting->preferences,
        ]);
    }

    public function update(UpdateTenantSettingRequest $request): JsonResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        Gate::authorize('manageSettings', $tenant);

        $validated = $request->validated();

        $setting = TenantSetting::query()->firstOrCreate(['tenant_id' => $tenant->id]);

        $setting->update([
            'timezone' => $validated['timezone'],
            'locale' => $validated['locale'],
            'date_format' => $validated['date_format'],
            'theme' => $validated['theme'],
            'notifications_enabled' => (bool) $validated['notifications_enabled'],
            'preferences' => isset($validated['preferences']) && is_array($validated['preferences']) ? $validated['preferences'] : null,
        ]);

        return response()->json([
            'message' => 'Configurações atualizadas com sucesso.',
            'settings' => [
                'id' => $setting->id,
                'tenant_id' => $setting->tenant_id,
                'timezone' => $setting->timezone,
                'locale' => $setting->locale,
                'date_format' => $setting->date_format,
                'theme' => $setting->theme,
                'notifications_enabled' => $setting->notifications_enabled,
                'preferences' => $setting->preferences,
            ],
        ]);
    }
}
