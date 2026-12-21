<?php

namespace App\Actions\Onboarding;

use App\Enums\ChecklistKey;
use App\Models\Tenant;
use App\Models\TenantChecklistItem;
use App\Models\TenantOnboarding;
use App\Support\TenantContext;

class CompleteChecklistItemAction
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    public function execute(Tenant $tenant, ChecklistKey $key): ?TenantChecklistItem
    {
        return $this->tenantContext->runWith($tenant, function () use ($tenant, $key): ?TenantChecklistItem {
            $item = TenantChecklistItem::query()
                ->where('tenant_id', $tenant->id)
                ->where('key', $key)
                ->first();

            if (! $item instanceof TenantChecklistItem) {
                return null;
            }

            if (! $item->is_completed) {
                $item->markAsCompleted();
            }

            $hasPendingItems = TenantChecklistItem::query()
                ->where('tenant_id', $tenant->id)
                ->where('is_completed', false)
                ->exists();

            if (! $hasPendingItems) {
                $onboarding = TenantOnboarding::query()
                    ->where('tenant_id', $tenant->id)
                    ->first();

                $onboarding?->complete();
            }

            return $item;
        });
    }
}
