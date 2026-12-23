<?php

namespace App\Actions\Onboarding;

use App\Enums\ChecklistKey;
use App\Enums\OnboardingStep;
use App\Models\Tenant;
use App\Models\TenantChecklistItem;
use App\Models\TenantOnboarding;
use App\Support\TenantContext;

class InitializeTenantOnboardingAction
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function execute(Tenant $tenant): TenantOnboarding
    {
        return $this->tenantContext->runWith($tenant, static function () use ($tenant): TenantOnboarding {
            $onboarding = TenantOnboarding::query()
                ->where('tenant_id', $tenant->id)
                ->first();

            if (! $onboarding instanceof TenantOnboarding) {
                $onboarding = TenantOnboarding::query()->create([
                    'tenant_id' => $tenant->id,
                    'current_step' => OnboardingStep::Branding,
                    'is_completed' => false,
                    'completed_at' => null,
                ]);
            }

            foreach (ChecklistKey::cases() as $key) {
                $exists = TenantChecklistItem::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('key', $key)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $isAutoCompleted = $key === ChecklistKey::OrganizationCreated;

                TenantChecklistItem::query()->create([
                    'tenant_id' => $tenant->id,
                    'key' => $key,
                    'title' => $key->title(),
                    'description' => $key->description(),
                    'action_url' => $key->defaultActionUrl(),
                    'sort_order' => $key->defaultOrder(),
                    'is_completed' => $isAutoCompleted,
                    'completed_at' => $isAutoCompleted ? now() : null,
                ]);
            }

            return $onboarding;
        });
    }
}
