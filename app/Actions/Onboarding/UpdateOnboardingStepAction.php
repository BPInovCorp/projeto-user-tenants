<?php

namespace App\Actions\Onboarding;

use App\Enums\OnboardingStep;
use App\Models\Tenant;
use App\Models\TenantOnboarding;
use App\Support\TenantContext;

class UpdateOnboardingStepAction
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function execute(Tenant $tenant, OnboardingStep $step): TenantOnboarding
    {
        return $this->tenantContext->runWith($tenant, static function () use ($tenant, $step): TenantOnboarding {
            $onboarding = TenantOnboarding::query()->firstOrCreate(
                ['tenant_id' => $tenant->id],
                [
                    'current_step' => OnboardingStep::Branding,
                    'is_completed' => false,
                    'completed_at' => null,
                ],
            );

            $onboarding->setStep($step);

            return $onboarding;
        });
    }
}
