<?php

namespace Tests\Feature\Onboarding;

use App\Actions\Onboarding\CompleteChecklistItemAction;
use App\Actions\Tenants\CreateTenantAction;
use App\Enums\ChecklistKey;
use App\Enums\OnboardingStep;
use App\Models\TenantChecklistItem;
use App\Models\TenantOnboarding;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantChecklistTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected CompleteChecklistItemAction $completeChecklistItemAction;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->completeChecklistItemAction = app(CompleteChecklistItemAction::class);
        $this->tenantContext = app(TenantContext::class);
    }

    public function test_completing_checklist_item_marks_as_completed_and_sets_timestamp(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Checklist');

        $this->tenantContext->set($tenant);

        $item = $this->completeChecklistItemAction->execute($tenant, ChecklistKey::BrandingConfigured);

        $this->assertNotNull($item);
        $this->assertTrue($item->is_completed);
        $this->assertNotNull($item->completed_at);
    }

    public function test_completing_already_completed_item_does_not_overwrite_original_timestamp(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Idempotente');

        $this->tenantContext->set($tenant);

        $item = TenantChecklistItem::query()
            ->where('tenant_id', $tenant->id)
            ->where('key', ChecklistKey::OrganizationCreated)
            ->firstOrFail();

        $originalTimestamp = $item->completed_at;
        $this->assertNotNull($originalTimestamp);

        $this->travel(5)->days();

        $processed = $this->completeChecklistItemAction->execute($tenant, ChecklistKey::OrganizationCreated);

        $this->assertNotNull($processed);
        $this->assertTrue($processed->is_completed);
        $this->assertSame($originalTimestamp->toDateTimeString(), $processed->fresh()?->completed_at?->toDateTimeString());
    }

    public function test_completing_all_checklist_items_automatically_completes_global_onboarding(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Completa');

        $this->tenantContext->set($tenant);

        $this->completeChecklistItemAction->execute($tenant, ChecklistKey::BrandingConfigured);
        $this->completeChecklistItemAction->execute($tenant, ChecklistKey::PreferencesConfigured);
        $this->completeChecklistItemAction->execute($tenant, ChecklistKey::InviteFirstMember);

        $onboarding = TenantOnboarding::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertFalse($onboarding->is_completed);

        $this->completeChecklistItemAction->execute($tenant, ChecklistKey::ExploreDashboard);

        $onboarding->refresh();
        $this->assertTrue($onboarding->is_completed);
        $this->assertSame(OnboardingStep::Completed, $onboarding->current_step);
        $this->assertNotNull($onboarding->completed_at);
    }

    public function test_completing_item_respects_tenant_context(): void
    {
        $owner = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($owner, 'Tenant Alfa');
        $tenantB = $this->createTenantAction->execute($owner, 'Tenant Beta');

        $this->tenantContext->set($tenantA);

        $this->completeChecklistItemAction->execute($tenantA, ChecklistKey::BrandingConfigured);

        $this->tenantContext->set($tenantB);

        $itemB = TenantChecklistItem::query()
            ->where('tenant_id', $tenantB->id)
            ->where('key', ChecklistKey::BrandingConfigured)
            ->firstOrFail();

        $this->assertFalse($itemB->is_completed);
    }
}
