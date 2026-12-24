<?php

namespace App\Http\Controllers\Tenants;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\UpdateTenantSettingRequest;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TenantSettingController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function edit(Request $request): InertiaResponse|RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        if (! $tenant instanceof Tenant) {
            return redirect()->route('tenants.index')
                ->with('error', 'Crie ou selecione um tenant ativo antes de continuar.');
        }

        Gate::authorize('manageSettings', $tenant);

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

        return Inertia::render('tenants/Settings', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'is_active' => $tenant->is_active,
            ],
            'setting' => [
                'id' => $setting->id,
                'timezone' => $setting->timezone,
                'locale' => $setting->locale,
                'date_format' => $setting->date_format,
                'theme' => $setting->theme,
                'logo_path' => $setting->logo_path,
                'primary_color' => $setting->primary_color,
                'secondary_color' => $setting->secondary_color,
                'notifications_enabled' => $setting->notifications_enabled,
                'preferences' => $setting->preferences ?? [],
            ],
        ]);
    }

    public function update(UpdateTenantSettingRequest $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();
        assert($tenant instanceof Tenant);

        $validated = $request->validated();

        $setting = TenantSetting::query()->firstOrCreate(['tenant_id' => $tenant->id]);
        $logoFile = $request->file('logo');
        $logoPath = $setting->logo_path;

        if ($logoFile instanceof UploadedFile) {
            if ($logoPath !== null && str_starts_with($logoPath, '/storage/')) {
                Storage::disk('public')->delete(substr($logoPath, strlen('/storage/')));
            }

            $storedPath = $logoFile->store('tenants/'.$tenant->id.'/logos', 'public');
            $logoPath = is_string($storedPath) ? '/storage/'.$storedPath : $logoPath;
        }

        $setting->update([
            'timezone' => $validated['timezone'],
            'locale' => $validated['locale'],
            'date_format' => $validated['date_format'],
            'theme' => $validated['theme'],
            'logo_path' => $logoPath,
            'primary_color' => isset($validated['primary_color']) && is_string($validated['primary_color']) ? $validated['primary_color'] : $setting->primary_color,
            'secondary_color' => isset($validated['secondary_color']) && is_string($validated['secondary_color']) ? $validated['secondary_color'] : $setting->secondary_color,
            'notifications_enabled' => (bool) $validated['notifications_enabled'],
            'preferences' => isset($validated['preferences']) && is_array($validated['preferences']) ? $validated['preferences'] : null,
        ]);

        return back()->with('success', 'Configurações do tenant atualizadas com sucesso.');
    }
}
