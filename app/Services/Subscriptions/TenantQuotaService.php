<?php

namespace App\Services\Subscriptions;

use App\Enums\PlanFeature;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Support\TenantContext;

class TenantQuotaService
{
    public const WARNING_THRESHOLD_DAYS = 3;

    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function usersUsageCount(?Tenant $tenant = null): int
    {
        $targetTenant = $tenant ?? $this->tenantContext->get();

        if (! $targetTenant instanceof Tenant) {
            return 0;
        }

        return TenantMembership::withoutGlobalScopes()
            ->where('tenant_id', $targetTenant->id)
            ->where('is_active', true)
            ->count();
    }

    public function canAddUser(?Tenant $tenant = null): bool
    {
        $targetTenant = $tenant ?? $this->tenantContext->get();

        if (! $targetTenant instanceof Tenant) {
            return false;
        }

        $subscription = $targetTenant->activeSubscription();

        if (! $subscription instanceof Subscription) {
            return false;
        }

        $plan = $subscription->plan;

        if (! $plan instanceof Plan) {
            return false;
        }

        if ($plan->hasUnlimitedUsers()) {
            return true;
        }

        return $this->usersUsageCount($targetTenant) < (int) $plan->max_users;
    }

    public function maxUsers(?Tenant $tenant = null): ?int
    {
        $targetTenant = $tenant ?? $this->tenantContext->get();

        return $targetTenant?->activeSubscription()?->plan?->max_users;
    }

    public function hasFeature(PlanFeature|string $feature, ?Tenant $tenant = null): bool
    {
        $targetTenant = $tenant ?? $this->tenantContext->get();

        if (! $targetTenant instanceof Tenant) {
            return false;
        }

        $subscription = $targetTenant->activeSubscription();

        if (! $subscription instanceof Subscription) {
            return false;
        }

        if (! $subscription->status->canAccessFeatures()) {
            return false;
        }

        $plan = $subscription->plan;

        if (! $plan instanceof Plan) {
            return false;
        }

        $featureEnum = is_string($feature) ? PlanFeature::tryFrom($feature) : $feature;

        if (! $featureEnum instanceof PlanFeature) {
            return false;
        }

        return $plan->hasFeature($featureEnum);
    }

    public function isTrialExpiringSoon(?Tenant $tenant = null): bool
    {
        $targetTenant = $tenant ?? $this->tenantContext->get();

        if (! $targetTenant instanceof Tenant) {
            return false;
        }

        $subscription = $targetTenant->activeSubscription();

        if (! $subscription instanceof Subscription) {
            return false;
        }

        if ($subscription->status !== SubscriptionStatus::Trialing || $subscription->trial_ends_at === null) {
            return false;
        }

        if ($subscription->trial_ends_at->isPast()) {
            return false;
        }

        $threshold = now()->addDays(self::WARNING_THRESHOLD_DAYS);

        return $subscription->trial_ends_at->lte($threshold);
    }
}
