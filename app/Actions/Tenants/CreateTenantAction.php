<?php

namespace App\Actions\Tenants;

use App\Actions\Onboarding\InitializeTenantOnboardingAction;
use App\Actions\Subscriptions\StartTrialSubscriptionAction;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateTenantAction
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected InitializeTenantOnboardingAction $initializeTenantOnboardingAction,
        protected StartTrialSubscriptionAction $startTrialSubscriptionAction,
    ) {}

    /**
     * @param  array<string, mixed>  $settings
     */
    public function execute(User $owner, string $name, ?string $slug = null, array $settings = []): Tenant
    {
        if (! $owner->can_create_tenants) {
            throw new AuthorizationException('Não tem autorização para criar novos tenants.');
        }

        $resolvedSlug = $this->resolveSlug($name, $slug);

        return DB::transaction(function () use ($owner, $name, $resolvedSlug, $settings): Tenant {
            $tenant = Tenant::create([
                'owner_id' => $owner->id,
                'name' => trim($name),
                'slug' => $resolvedSlug,
                'is_active' => true,
            ]);

            $this->tenantContext->runWith($tenant, function () use ($tenant, $owner, $settings): void {
                TenantMembership::create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $owner->id,
                    'role' => TenantRole::Owner,
                    'permissions' => null,
                    'is_active' => true,
                    'joined_at' => now(),
                ]);

                TenantSetting::create([
                    'tenant_id' => $tenant->id,
                    'timezone' => is_string($settings['timezone'] ?? null) ? $settings['timezone'] : 'Europe/Lisbon',
                    'locale' => is_string($settings['locale'] ?? null) ? $settings['locale'] : 'pt_PT',
                    'date_format' => is_string($settings['date_format'] ?? null) ? $settings['date_format'] : 'd/m/Y',
                    'theme' => is_string($settings['theme'] ?? null) ? $settings['theme'] : 'system',
                    'logo_path' => is_string($settings['logo_path'] ?? null) ? $settings['logo_path'] : null,
                    'primary_color' => is_string($settings['primary_color'] ?? null) ? $settings['primary_color'] : '#10b981',
                    'secondary_color' => is_string($settings['secondary_color'] ?? null) ? $settings['secondary_color'] : '#0f172a',
                    'notifications_enabled' => is_bool($settings['notifications_enabled'] ?? null) ? $settings['notifications_enabled'] : true,
                    'preferences' => is_array($settings['preferences'] ?? null) ? $settings['preferences'] : null,
                ]);

                $this->initializeTenantOnboardingAction->execute($tenant);
                $this->startTrialSubscriptionAction->execute($tenant);
            });

            return $tenant;
        });
    }

    protected function resolveSlug(string $name, ?string $slug): string
    {
        if ($slug !== null && trim($slug) !== '') {
            return Str::slug($slug);
        }

        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'tenant';
        }

        $candidate = $baseSlug;
        $suffix = 2;

        while (Tenant::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
