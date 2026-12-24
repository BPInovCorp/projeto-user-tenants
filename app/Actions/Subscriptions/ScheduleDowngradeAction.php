<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionAuditAction;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ScheduleDowngradeAction
{
    public function __construct(
        protected TenantContext $tenantContext,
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

                $currentPlan = $subscription->plan;

                if (! $currentPlan instanceof Plan) {
                    throw new RuntimeException('Subscrição sem plano válido associado.');
                }

                if ($currentPlan->id === $newPlan->id) {
                    throw new RuntimeException('O plano selecionado é idêntico ao plano atual.');
                }

                $now = now();
                $effectiveDate = $subscription->current_period_ends_at ?? $now->copy()->addMonth();

                $subscription->update([
                    'pending_plan_id' => $newPlan->id,
                ]);

                SubscriptionAuditLog::query()->create([
                    'tenant_id' => $tenant->id,
                    'subscription_id' => $subscription->id,
                    'user_id' => $actor?->id,
                    'action' => SubscriptionAuditAction::DowngradeScheduled,
                    'from_plan_id' => $currentPlan->id,
                    'to_plan_id' => $newPlan->id,
                    'prorated_amount_cents' => 0,
                    'currency' => $newPlan->currency,
                    'description' => 'Downgrade agendado para o final do ciclo de faturação corrente.',
                    'metadata' => [
                        'from_plan_slug' => $currentPlan->slug,
                        'to_plan_slug' => $newPlan->slug,
                        'effective_at' => $effectiveDate->toIso8601String(),
                    ],
                    'created_at' => $now,
                ]);

                return $subscription->refresh();
            });
        });
    }
}
