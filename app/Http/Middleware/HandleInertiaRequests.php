<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $tenantContext = app(TenantContext::class);
        $activeTenant = $tenantContext->get();

        $activeTenantData = null;
        $accessibleTenants = [];

        if ($user instanceof User) {
            if ($activeTenant instanceof Tenant) {
                $membership = $user->membershipForTenant($activeTenant);

                $onboarding = $activeTenant->onboarding;

                $activeTenantData = [
                    'id' => $activeTenant->id,
                    'name' => $activeTenant->name,
                    'slug' => $activeTenant->slug,
                    'is_owner' => $activeTenant->isOwnedBy($user),
                    'role' => $membership?->role->value,
                    'role_label' => $membership?->role->label(),
                    'permissions' => $membership?->effectivePermissions() ?? [],
                    'setting' => $activeTenant->setting ? [
                        'timezone' => $activeTenant->setting->timezone,
                        'locale' => $activeTenant->setting->locale,
                        'date_format' => $activeTenant->setting->date_format,
                        'theme' => $activeTenant->setting->theme,
                        'logo_path' => $activeTenant->setting->logo_path,
                        'primary_color' => $activeTenant->setting->primary_color,
                        'secondary_color' => $activeTenant->setting->secondary_color,
                    ] : null,
                    'onboarding' => $onboarding ? [
                        'current_step' => $onboarding->current_step->value,
                        'is_completed' => $onboarding->is_completed,
                    ] : null,
                ];
            }

            $accessibleTenants = $user->accessibleTenants()
                ->orderBy('name')
                ->get(['tenants.id', 'tenants.name', 'tenants.slug'])
                ->map(static fn (Tenant $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'slug' => $item->slug,
                    'is_current' => $item->id === $activeTenant?->id,
                ])
                ->values()
                ->all();
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'tenant' => [
                'active' => $activeTenantData,
                'accessible' => $accessibleTenants,
                'can_create' => $user instanceof User ? $user->can_create_tenants : false,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
