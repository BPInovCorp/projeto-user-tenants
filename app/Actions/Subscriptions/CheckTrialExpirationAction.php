<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\TenantContext;

class CheckTrialExpirationAction
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function execute(?Tenant $tenant = null): int
    {
        if ($tenant instanceof Tenant) {
            return $this->expireForTenant($tenant);
        }

        return $this->expireGlobally();
    }

    protected function expireForTenant(Tenant $tenant): int
    {
        return $this->tenantContext->runWith($tenant, static function () use ($tenant): int {
            $expiredSubscriptions = Subscription::query()
                ->where('tenant_id', $tenant->id)
                ->where('status', SubscriptionStatus::Trialing)
                ->where('trial_ends_at', '<=', now())
                ->get();

            foreach ($expiredSubscriptions as $subscription) {
                $subscription->update([
                    'status' => SubscriptionStatus::PastDue,
                ]);
            }

            return $expiredSubscriptions->count();
        });
    }

    protected function expireGlobally(): int
    {
        $expiredSubscriptions = Subscription::withoutGlobalScope(TenantScope::class)
            ->where('status', SubscriptionStatus::Trialing)
            ->where('trial_ends_at', '<=', now())
            ->get();

        $count = 0;

        foreach ($expiredSubscriptions as $subscription) {
            $tenant = Tenant::query()->find($subscription->tenant_id);

            if (! $tenant instanceof Tenant) {
                continue;
            }

            $this->tenantContext->runWith($tenant, static function () use ($subscription): void {
                $subscription->update([
                    'status' => SubscriptionStatus::PastDue,
                ]);
            });

            $count++;
        }

        return $count;
    }
}
