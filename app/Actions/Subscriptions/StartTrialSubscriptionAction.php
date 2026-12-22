<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\TenantContext;

class StartTrialSubscriptionAction
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function execute(Tenant $tenant, ?Plan $plan = null): Subscription
    {
        return $this->tenantContext->runWith($tenant, function () use ($tenant, $plan): Subscription {
            $existingActive = Subscription::query()
                ->where('tenant_id', $tenant->id)
                ->whereIn('status', [SubscriptionStatus::Trialing, SubscriptionStatus::Active])
                ->first();

            if ($existingActive instanceof Subscription) {
                return $existingActive;
            }

            $selectedPlan = $plan ?? Plan::query()->where('slug', 'profissional')->first()
                ?? Plan::query()->where('is_active', true)->orderBy('sort_order')->first();

            if (! $selectedPlan instanceof Plan) {
                $selectedPlan = Plan::query()->create([
                    'name' => 'Plano Profissional',
                    'slug' => 'profissional',
                    'description' => 'Plano experimental com funcionalidades completas.',
                    'price_cents' => 2900,
                    'currency' => 'EUR',
                    'billing_period' => 'monthly',
                    'is_active' => true,
                    'sort_order' => 20,
                    'max_users' => 15,
                    'max_storage_mb' => 5120,
                    'trial_days' => 14,
                    'features' => [
                        'advanced_branding',
                        'export_reports',
                    ],
                ]);
            }

            $trialDays = $selectedPlan->trial_days > 0 ? $selectedPlan->trial_days : 14;

            return Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $selectedPlan->id,
                'status' => SubscriptionStatus::Trialing,
                'starts_at' => now(),
                'trial_ends_at' => now()->addDays($trialDays),
                'trial_warning_sent_at' => null,
                'ends_at' => null,
                'canceled_at' => null,
            ]);
        });
    }
}
