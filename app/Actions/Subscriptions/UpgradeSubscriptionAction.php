<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionAuditAction;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscriptions\BillingCalculatorService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UpgradeSubscriptionAction
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected BillingCalculatorService $calculator,
    ) {}

    public function execute(Tenant $tenant, Plan $newPlan, ?User $actor = null): Subscription
    {
        return DB::transaction(function () use ($tenant, $newPlan, $actor): Subscription {
            return $this->tenantContext->runWith($tenant, function () use ($tenant, $newPlan, $actor): Subscription {
                $subscription = $tenant->subscription;

                if (! $subscription instanceof Subscription) {
                    throw new RuntimeException('O tenant não possui qualquer subscrição para atualizar.');
                }

                if ($subscription->isCanceled()) {
                    throw new RuntimeException('A subscrição encontra-se cancelada. Esta ação não é reversível.');
                }

                $oldPlan = $subscription->plan;

                if (! $oldPlan instanceof Plan) {
                    throw new RuntimeException('Subscrição sem plano válido associado.');
                }

                if ($oldPlan->id === $newPlan->id) {
                    throw new RuntimeException('O tenant já se encontra no plano selecionado.');
                }

                $proratedAmount = $this->calculator->calculateUpgradeProration($subscription, $newPlan);

                $now = now();
                $periodStart = $subscription->current_period_starts_at ?? $now;
                $periodEnd = $subscription->current_period_ends_at ?? $now->copy()->addMonth();

                $subscription->update([
                    'plan_id' => $newPlan->id,
                    'pending_plan_id' => null,
                    'status' => SubscriptionStatus::Active,
                    'trial_ends_at' => null,
                    'current_period_starts_at' => $periodStart,
                    'current_period_ends_at' => $periodEnd,
                    'ends_at' => null,
                    'canceled_at' => null,
                ]);

                SubscriptionAuditLog::query()->create([
                    'tenant_id' => $tenant->id,
                    'subscription_id' => $subscription->id,
                    'user_id' => $actor?->id,
                    'action' => SubscriptionAuditAction::Upgraded,
                    'from_plan_id' => $oldPlan->id,
                    'to_plan_id' => $newPlan->id,
                    'prorated_amount_cents' => $proratedAmount,
                    'currency' => $newPlan->currency,
                    'description' => 'Upgrade imediato com cobrança proporcional pró-rata.',
                    'metadata' => [
                        'from_plan_slug' => $oldPlan->slug,
                        'to_plan_slug' => $newPlan->slug,
                        'remaining_days' => $this->calculator->cycleDaysRemaining($subscription),
                    ],
                    'created_at' => $now,
                ]);

                return $subscription->refresh();
            });
        });
    }
}
