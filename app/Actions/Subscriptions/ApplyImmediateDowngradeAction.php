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
use App\Services\Subscriptions\TenantQuotaService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ApplyImmediateDowngradeAction
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected BillingCalculatorService $calculator,
        protected TenantQuotaService $quotaService,
    ) {}

    public function execute(Tenant $tenant, Plan $newPlan, ?User $actor = null): Subscription
    {
        return DB::transaction(function () use ($tenant, $newPlan, $actor): Subscription {
            return $this->tenantContext->runWith($tenant, function () use ($tenant, $newPlan, $actor): Subscription {
                $subscription = $tenant->subscription;

                if (! $subscription instanceof Subscription) {
                    throw new RuntimeException('O tenant não possui qualquer subscrição ativa.');
                }

                if ($subscription->isCanceled()) {
                    throw new RuntimeException('A subscrição encontra-se cancelada. Esta ação não é reversível.');
                }

                $oldPlan = $subscription->plan;

                if (! $oldPlan instanceof Plan) {
                    throw new RuntimeException('Subscrição sem plano válido associado.');
                }

                if ($oldPlan->id === $newPlan->id) {
                    throw new RuntimeException('O plano selecionado é idêntico ao plano atual.');
                }

                $usersCount = $this->quotaService->usersUsageCount($tenant);

                if ($newPlan->max_users !== null && $usersCount > $newPlan->max_users) {
                    throw new RuntimeException(
                        "Existem {$usersCount} membros ativos, mas o {$newPlan->name} permite no máximo {$newPlan->max_users}. Reduza os membros ou agende para o fim do ciclo.",
                    );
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
                    'action' => SubscriptionAuditAction::DowngradeApplied,
                    'from_plan_id' => $oldPlan->id,
                    'to_plan_id' => $newPlan->id,
                    'prorated_amount_cents' => $proratedAmount,
                    'currency' => $newPlan->currency,
                    'description' => 'Downgrade aplicado imediatamente com ajuste proporcional.',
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
