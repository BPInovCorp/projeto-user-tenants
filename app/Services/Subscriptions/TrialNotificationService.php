<?php

namespace App\Services\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\TenantContext;

class TrialNotificationService
{
    public const WARNING_THRESHOLD_DAYS = 3;

    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function sendWarnings(?Tenant $tenant = null): int
    {
        if ($tenant instanceof Tenant) {
            return $this->sendWarningsForTenant($tenant);
        }

        return $this->sendWarningsGlobally();
    }

    protected function sendWarningsForTenant(Tenant $tenant): int
    {
        return $this->tenantContext->runWith($tenant, function () use ($tenant): int {
            $threshold = now()->addDays(self::WARNING_THRESHOLD_DAYS);

            $candidates = Subscription::query()
                ->where('tenant_id', $tenant->id)
                ->where('status', SubscriptionStatus::Trialing)
                ->whereNull('trial_warning_sent_at')
                ->where('trial_ends_at', '<=', $threshold)
                ->where('trial_ends_at', '>', now())
                ->get();

            foreach ($candidates as $subscription) {
                $subscription->update([
                    'trial_warning_sent_at' => now(),
                ]);
            }

            return $candidates->count();
        });
    }

    protected function sendWarningsGlobally(): int
    {
        $threshold = now()->addDays(self::WARNING_THRESHOLD_DAYS);

        $candidates = Subscription::withoutGlobalScope(TenantScope::class)
            ->where('status', SubscriptionStatus::Trialing)
            ->whereNull('trial_warning_sent_at')
            ->where('trial_ends_at', '<=', $threshold)
            ->where('trial_ends_at', '>', now())
            ->get();

        $count = 0;

        foreach ($candidates as $subscription) {
            $tenant = Tenant::query()->find($subscription->tenant_id);

            if (! $tenant instanceof Tenant) {
                continue;
            }

            $this->tenantContext->runWith($tenant, static function () use ($subscription): void {
                $subscription->update([
                    'trial_warning_sent_at' => now(),
                ]);
            });

            $count++;
        }

        return $count;
    }
}
