<?php

namespace Tests\Feature\Onboarding;

use App\Actions\Onboarding\InitializeTenantOnboardingAction;
use App\Actions\Onboarding\UpdateOnboardingStepAction;
use App\Actions\Tenants\CreateTenantAction;
use App\Enums\ChecklistKey;
use App\Enums\OnboardingStep;
use App\Models\Scopes\TenantScope;
use App\Models\TenantChecklistItem;
use App\Models\TenantOnboarding;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantOnboardingSetupTest extends TestCase
{
    use RefreshDatabase;

    protected CreateTenantAction $createTenantAction;

    protected InitializeTenantOnboardingAction $initializeOnboardingAction;

    protected UpdateOnboardingStepAction $updateStepAction;

    protected TenantContext $tenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenantAction = app(CreateTenantAction::class);
        $this->initializeOnboardingAction = app(InitializeTenantOnboardingAction::class);
        $this->updateStepAction = app(UpdateOnboardingStepAction::class);
        $this->tenantContext = app(TenantContext::class);
    }

    public function test_tenant_creation_automatically_provisions_onboarding_and_checklist(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Startup Inovadora');

        $this->tenantContext->set($tenant);

        $onboarding = TenantOnboarding::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame(OnboardingStep::Branding, $onboarding->current_step);
        $this->assertFalse($onboarding->is_completed);
        $this->assertNull($onboarding->completed_at);

        $items = TenantChecklistItem::query()->where('tenant_id', $tenant->id)->get();
        $this->assertCount(5, $items);

        $createdItem = $items->firstWhere('key', ChecklistKey::OrganizationCreated);
        $this->assertNotNull($createdItem);
        $this->assertTrue($createdItem->is_completed);
        $this->assertNotNull($createdItem->completed_at);

        $pendingItems = $items->where('is_completed', false);
        $this->assertCount(4, $pendingItems);
    }

    public function test_initialization_is_idempotent_and_prevents_duplicate_records(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Empresa Repetida');

        $this->tenantContext->set($tenant);

        $this->initializeOnboardingAction->execute($tenant);
        $this->initializeOnboardingAction->execute($tenant);

        $this->assertSame(1, TenantOnboarding::query()->where('tenant_id', $tenant->id)->count());
        $this->assertSame(5, TenantChecklistItem::query()->where('tenant_id', $tenant->id)->count());
    }

    public function test_onboarding_step_can_be_transitioned(): void
    {
        $owner = User::factory()->create();
        $tenant = $this->createTenantAction->execute($owner, 'Progresso Empresa');

        $this->tenantContext->set($tenant);

        $onboarding = $this->updateStepAction->execute($tenant, OnboardingStep::Team);
        $this->assertSame(OnboardingStep::Team, $onboarding->current_step);

        $onboarding = $this->updateStepAction->execute($tenant, OnboardingStep::Checklist);
        $this->assertSame(OnboardingStep::Checklist, $onboarding->current_step);
    }

    public function test_onboarding_and_checklist_items_respect_tenant_isolation(): void
    {
        $owner = User::factory()->create();
        $tenantA = $this->createTenantAction->execute($owner, 'Tenant A');
        $tenantB = $this->createTenantAction->execute($owner, 'Tenant B');

        $this->tenantContext->set($tenantA);

        $itemsA = TenantChecklistItem::query()->get();
        $this->assertCount(5, $itemsA);

        $itemB = TenantChecklistItem::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenantB->id)
            ->firstOrFail();

        $this->assertNull(TenantChecklistItem::query()->find($itemB->id));
    }
}
