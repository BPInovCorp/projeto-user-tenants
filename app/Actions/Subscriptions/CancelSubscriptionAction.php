<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionAuditAction;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CancelSubscriptionAction
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function execute(Tenant $tenant, ?User $actor = null): Subscription
    {
        return DB::transaction(function () use ($tenant, $actor): Subscription {
            return $this->tenantContext->runWith($tenant, function () use ($tenant, $actor): Subscription {
                $subscription = $tenant->subscription;

                if (! $subscription instanceof Subscription) {
                    throw new RuntimeException('O tenant não possui qualquer subscrição para cancelar.');
                }

                if ($subscription->isCanceled()) {
                    return $subscription;
                }

                $now = now();
                $isOnTrial = $subscription->onTrial();
                $plan = $subscription->plan;

                $effectiveEndsAt = $isOnTrial
                    ? $now
                    : ($subscription->current_period_ends_at ?? $now->copy()->addMonth());

                $description = $isOnTrial
                    ? 'Cancelamento de subscrição registado durante o período experimental.'
                    : 'Cancelamento de subscrição registado. Acesso mantido até ao termo do ciclo contratado.';

                $subscription->update([
                    'status' => SubscriptionStatus::Canceled,
                    'canceled_at' => $now,
                    'ends_at' => $effectiveEndsAt,
                    'pending_plan_id' => null,
                ]);

                SubscriptionAuditLog::query()->create([
                    'tenant_id' => $tenant->id,
                    'subscription_id' => $subscription->id,
                    'user_id' => $actor?->id,
                    'action' => SubscriptionAuditAction::Canceled,
                    'from_plan_id' => $plan?->id,
                    'to_plan_id' => null,
                    'prorated_amount_cents' => 0,
                    'currency' => $plan instanceof Plan ? $plan->currency : 'EUR',
                    'description' => $description,
                    'metadata' => [
                        'was_trial' => $isOnTrial,
                        'ends_at' => $effectiveEndsAt->toIso8601String(),
                        'cycle_end' => $subscription->current_period_ends_at?->toIso8601String(),
                    ],
                    'created_at' => $now,
                ]);

                return $subscription->refresh();
            });
        });
    }
}
